<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Controller\BaseController;
use App\Entity\StoreCoupon;
use App\Form\Store\ShippingAddressForm;
use App\Shared\Exception\AppException;
use App\Shared\Exception\BadRequestException;
use App\Shared\Translation\ExceptionTranslator;
use App\Store\CartManager;
use App\Store\Coupon\StoreCouponManager;
use App\Store\ShippingAddressManager;
use App\Store\ShippingCalculator;
use App\Store\StoreOrderManager;
use App\Store\StoreSettings;
use App\Wallet\WalletManager;
use Closure;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Component\Session\SessionManagerInterface;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[IsGranted('IS_AUTHENTICATED')]
class StoreCartController extends BaseController
{
    private const ID_PATTERN = '\d+';

    public const ADDED_KEY = 'store_added';

    private const COUPON_KEY = 'store_coupon';

    #[Route('/cart', name: 'store_cart', methods: ['GET'])]
    public function index(CartManager $cart, StoreCouponManager $coupons, StoreSettings $settings, WalletManager $wallets): Response
    {
        $view = $cart->view($this->getUser());

        return $this->renderPage('store/cart.html.twig', [
            'cart' => $view,
            'coupon' => $this->coupon($coupons->evaluate($this->couponCode(), $this->getUser(), $view)),
            'visible' => $settings->isVisible(),
            'balance' => $wallets->balance($this->getUser()),
            'csrfId' => StoreController::CSRF_ID,
        ]);
    }

    #[Route('/cart/add', name: 'store_cart_add', methods: ['POST'])]
    public function add(Request $request, CartManager $cart): Response
    {
        $slug = $request->request->getString('product');
        $known = preg_match('/^' . self::SLUG_PATTERN . '$/D', $slug) === 1;
        $variant = (int) $request->request->getString('variant');
        $quantity = max(1, (int) $request->request->getString('quantity', '1'));

        return $this->attempt(
            $request,
            $known ? null : 'store.cart.added',
            function () use ($cart, $variant, $quantity, $known): void {
                $cart->add($this->getUser(), $variant, $quantity);

                if ($known) {
                    $this->session()->set(self::ADDED_KEY, ['variant' => $variant, 'quantity' => $quantity]);
                }
            },
            $known ? $this->redirectToRoute('store_show', ['slug' => $slug]) : $this->redirectToRoute('store_index'),
        );
    }

    #[Route('/cart/coupon', name: 'store_coupon', methods: ['POST'])]
    public function applyCoupon(Request $request, CartManager $cart, StoreCouponManager $coupons): Response
    {
        $code = mb_substr(trim($request->request->getString('code')), 0, StoreCoupon::CODE_LENGTH);

        return $this->attempt(
            $request,
            $code === '' ? 'store.coupon.removed' : 'store.coupon.applied',
            function () use ($code, $cart, $coupons): void {
                if ($code === '') {
                    $this->session()->remove(self::COUPON_KEY);

                    return;
                }

                $result = $coupons->evaluate($code, $this->getUser(), $cart->view($this->getUser()));

                if ($result['error'] !== null) {
                    throw $result['error'];
                }

                if ($result['code'] === null) {
                    throw new BadRequestException('store.cart_empty');
                }

                $this->session()->set(self::COUPON_KEY, $result['code']);
            },
            $this->redirectToRoute($request->request->getString('back') === 'checkout' ? 'store_checkout' : 'store_cart'),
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

                $order = $orders->place($user, (int) $request->request->getString('total'), $comment, $this->couponCode());
                $this->session()->remove(self::COUPON_KEY);
                $this->addFlash('success', 'store.order.placed');

                return $this->redirectToRoute('store_order', ['reference' => $order->getReference()]);
            } catch (AppException $exception) {
                $this->addFlash('danger', $this->get(ExceptionTranslator::class)->translate($exception));

                $summary = $orders->summary($user, $this->couponCode());
                $this->coupon($summary['coupon']);

                return $this->redirectToRoute($summary['cart']['valid'] ? 'store_checkout' : 'store_cart');
            }
        }

        $summary = $orders->summary($user, $this->couponCode());

        if (!$summary['cart']['valid'] || !$settings->isVisible()) {
            return $this->redirectToRoute('store_cart');
        }

        if ($summary['cart']['physical'] && $summary['address'] === null) {
            return $this->redirectToRoute('store_address');
        }

        return $this->renderPage('store/checkout.html.twig', [
            ...$summary,
            'coupon' => $this->coupon($summary['coupon']),
            'error' => $summary['error'] === null ? null : $this->get(ExceptionTranslator::class)->translate($summary['error']),
            'balance' => $wallets->balance($user),
            'csrfId' => StoreController::CSRF_ID,
        ]);
    }

    private function coupon(array $result): array
    {
        if ($result['error'] === null) {
            return $result;
        }

        $this->session()->remove(self::COUPON_KEY);

        return [...$result, 'error' => $this->get(ExceptionTranslator::class)->translate($result['error'])];
    }

    private function couponCode(): ?string
    {
        $code = $this->session()->get(self::COUPON_KEY);

        return is_string($code) ? $code : null;
    }

    private function session(): SessionManagerInterface
    {
        return $this->get(SessionManagerInterface::class);
    }

    private function attempt(Request $request, ?string $message, Closure $action, Response $success, ?Response $failure = null): Response
    {
        try {
            if (!$this->isCsrfTokenValid(StoreController::CSRF_ID, $request->request->getString('_token'))) {
                throw new BadRequestException('error.generic');
            }

            $action();

            if ($message !== null) {
                $this->addFlash('success', $message);
            }

            return $success;
        } catch (AppException $exception) {
            $this->addFlash('danger', $this->get(ExceptionTranslator::class)->translate($exception));

            return $failure ?? $success;
        }
    }
}
