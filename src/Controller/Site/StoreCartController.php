<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Controller\BaseController;
use App\Form\Store\ShippingAddressForm;
use App\Shared\Exception\AppException;
use App\Shared\Exception\BadRequestException;
use App\Shared\Translation\ExceptionTranslator;
use App\Store\CartManager;
use App\Store\ShippingAddressManager;
use App\Store\ShippingCalculator;
use App\Store\StoreOrderManager;
use App\Store\StoreSettings;
use App\Wallet\WalletManager;
use Closure;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[IsGranted('IS_AUTHENTICATED')]
class StoreCartController extends BaseController
{
    private const ID_PATTERN = '\d+';

    #[Route('/cart', name: 'store_cart', methods: ['GET'])]
    public function index(CartManager $cart, StoreSettings $settings, WalletManager $wallets): Response
    {
        return $this->renderPage('store/cart.html.twig', [
            'cart' => $cart->view($this->getUser()),
            'visible' => $settings->isVisible(),
            'balance' => $wallets->balance($this->getUser()),
            'csrfId' => StoreController::CSRF_ID,
        ]);
    }

    #[Route('/cart/add', name: 'store_cart_add', methods: ['POST'])]
    public function add(Request $request, CartManager $cart): Response
    {
        $slug = $request->request->getString('product');
        $back = preg_match('/^' . self::SLUG_PATTERN . '$/D', $slug) === 1
            ? $this->redirectToRoute('store_show', ['slug' => $slug])
            : $this->redirectToRoute('store_index');

        return $this->attempt(
            $request,
            'store.cart.added',
            fn () => $cart->add($this->getUser(), (int) $request->request->getString('variant'), (int) $request->request->getString('quantity', '1')),
            $this->redirectToRoute('store_cart'),
            $back,
        );
    }

    #[Route('/cart/{id}', name: 'store_cart_update', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function update(Request $request, int $id, CartManager $cart): Response
    {
        return $this->attempt(
            $request,
            'store.cart.updated',
            fn () => $cart->update($this->getUser(), $id, (int) $request->request->getString('quantity')),
            $this->redirectToRoute('store_cart'),
        );
    }

    #[Route('/cart/{id}/remove', name: 'store_cart_remove', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function remove(Request $request, int $id, CartManager $cart): Response
    {
        return $this->attempt(
            $request,
            'store.cart.removed',
            fn () => $cart->remove($this->getUser(), $id),
            $this->redirectToRoute('store_cart'),
        );
    }

    #[Route('/checkout/address', name: 'store_address', methods: ['GET', 'POST'])]
    public function address(Request $request, ShippingAddressManager $addresses, ShippingCalculator $shipping, CartManager $cart): Response
    {
        if (!$cart->view($this->getUser())['physical']) {
            return $this->redirectToRoute('store_cart');
        }

        $form = $this->createForm(ShippingAddressForm::class, $addresses->data($this->getUser()), ['countries' => $shipping->countries()]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $addresses->save($this->getUser(), $form->getData());

            return $this->redirectToRoute('store_checkout');
        }

        return $this->renderPage('store/address.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/checkout', name: 'store_checkout', methods: ['GET', 'POST'])]
    public function checkout(Request $request, StoreOrderManager $orders, StoreSettings $settings, WalletManager $wallets): Response
    {
        $user = $this->getUser();
        $comment = $request->request->getString('comment');

        if ($request->getMethod() === 'POST') {
            try {
                if (!$this->isCsrfTokenValid(StoreController::CSRF_ID, $request->request->getString('_token'))) {
                    throw new BadRequestException('error.generic');
                }

                $order = $orders->place($user, (int) $request->request->getString('total'), $comment);
                $this->addFlash('success', 'store.order.placed');

                return $this->redirectToRoute('store_order', ['reference' => $order->getReference()]);
            } catch (AppException $exception) {
                $this->addFlash('danger', $this->get(ExceptionTranslator::class)->translate($exception));

                return $this->redirectToRoute($orders->summary($user)['cart']['valid'] ? 'store_checkout' : 'store_cart');
            }
        }

        $summary = $orders->summary($user);

        if (!$summary['cart']['valid'] || !$settings->isVisible()) {
            return $this->redirectToRoute('store_cart');
        }

        if ($summary['cart']['physical'] && $summary['address'] === null) {
            return $this->redirectToRoute('store_address');
        }

        return $this->renderPage('store/checkout.html.twig', [
            ...$summary,
            'error' => $summary['error'] === null ? null : $this->get(ExceptionTranslator::class)->translate($summary['error']),
            'balance' => $wallets->balance($user),
            'csrfId' => StoreController::CSRF_ID,
        ]);
    }

    private function attempt(Request $request, string $message, Closure $action, Response $success, ?Response $failure = null): Response
    {
        try {
            if (!$this->isCsrfTokenValid(StoreController::CSRF_ID, $request->request->getString('_token'))) {
                throw new BadRequestException('error.generic');
            }

            $action();
            $this->addFlash('success', $message);

            return $success;
        } catch (AppException $exception) {
            $this->addFlash('danger', $this->get(ExceptionTranslator::class)->translate($exception));

            return $failure ?? $success;
        }
    }
}
