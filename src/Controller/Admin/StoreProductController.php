<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Form\Admin\Store\ProductCreateForm;
use App\Form\Admin\Store\ProductEditForm;
use App\Form\Admin\Store\ProductTranslationForm;
use App\Form\Admin\Store\ProductVariantsForm;
use App\Form\Establishment\EstablishmentPhotosForm;
use App\Repository\ProductCategoryRepository;
use App\Repository\ProductRepository;
use App\Repository\ShippingZoneRepository;
use App\Shared\Pagination\Paginator;
use App\Store\Coupon\StoreCouponManager;
use App\Store\Discount\DiscountEditor;
use App\Store\Enum\ProductType;
use App\Store\ProductManager;
use App\Store\ProductPhotoManager;
use App\Store\StoreSettings;
use Closure;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/store-products', name: 'store_product_')]
#[IsGranted(AdminPermission::StoreProducts->value)]
class StoreProductController extends AdminBaseController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request, ProductRepository $products, ProductCategoryRepository $categories, ShippingZoneRepository $zones, StoreSettings $settings): Response
    {
        $query = trim($request->query->getString('q'));
        $type = ProductType::tryFrom($request->query->getString('type'));
        $category = (int) $request->query->getString('category') ?: null;
        $state = $request->query->getString('state');
        $enabled = ['enabled' => true, 'disabled' => false][$state] ?? null;
        $page = $this->get(Paginator::class)->paginate(
            $products->createSearchQuery($query, $type, $category, $enabled),
            $this->pageNumber($request),
            $this->pageSize($request),
        );

        return $this->renderPage('store_product/index.html.twig', [
            'rows' => $page->getItems(),
            'page' => $page,
            'query' => $query,
            'type' => $type?->value ?? '',
            'types' => ProductType::cases(),
            'category' => $category === null ? '' : (string) $category,
            'categories' => $categories->findAllForAdmin(),
            'state' => $enabled === null ? '' : $state,
            'open' => $settings->isOpen(),
            'zones' => $zones->count(['enabled' => true]),
            'locales' => $this->locales()->all(),
        ]);
    }

    #[Route('/open', name: 'open', methods: ['POST'])]
    public function open(Request $request, StoreSettings $settings): Response
    {
        $open = $request->request->getString('enabled') === '1';

        return $this->perform(
            $request,
            $open ? 'store_product.opened' : 'store_product.closed',
            static fn () => $settings->setOpen($open),
            'admin_store_product_index',
        );
    }

    #[Route('/create', name: 'create', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        $form = $this->createForm(ProductCreateForm::class, ['type' => ProductType::Physical->value, 'enabled' => false, 'featured' => false, 'discountType' => DiscountEditor::NONE]);
        $product = null;

        if ($this->submit($form, $request, function (array $data) use (&$product): array {
            [$product, $errors] = $this->products()->create($data);

            return $errors;
        })) {
            $this->addFlash('success', 'store_product.created');

            return $this->redirectToRoute('admin_store_product_variants', ['id' => $product->getId()]);
        }

        return $this->renderPage('store_product/create.html.twig', [
            'form' => $form,
            'locale' => $this->locales()->get($this->locales()->source()),
        ]);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN])]
    public function edit(Request $request, int $id): Response
    {
        $product = $this->products()->find($id);
        $form = $this->createForm(ProductEditForm::class, $this->products()->settings($product));

        if ($this->submit($form, $request, fn (array $data): array => $this->products()->updateSettings($product, $data))) {
            $this->addFlash('success', 'store_product.saved');

            return $this->redirectToRoute('admin_store_product_edit', ['id' => $id]);
        }

        return $this->renderPage('store_product/edit.html.twig', [
            'product' => $product,
            'form' => $form,
            'locales' => $this->locales()->all(),
        ]);
    }

    #[Route('/{id}/variants', name: 'variants', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN])]
    public function variants(Request $request, int $id): Response
    {
        $product = $this->products()->find($id);
        $form = $this->createForm(ProductVariantsForm::class, $this->products()->variants($product));

        if ($this->submit($form, $request, fn (array $data): array => $this->products()->updateVariants($product, $data))) {
            $this->addFlash('success', 'store_product.variants.saved');

            return $this->redirectToRoute('admin_store_product_variants', ['id' => $id]);
        }

        return $this->renderPage('store_product/variants.html.twig', [
            'product' => $product,
            'form' => $form,
            'locales' => $this->locales()->all(),
            'maxItems' => ProductVariantsForm::MAX_ITEMS,
            'coupons' => $this->get(StoreCouponManager::class)->forVariants($product),
        ]);
    }

    #[Route('/{id}/photos', name: 'photos', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN])]
    public function photos(Request $request, int $id): Response
    {
        $product = $this->products()->find($id);
        $form = $this->createForm(EstablishmentPhotosForm::class);

        if ($this->submit($form, $request, fn (array $data) => $this->photoManager()->add($product, (array) $data['photos']))) {
            $this->addFlash('success', 'store_product.photos.added');

            return $this->redirectToRoute('admin_store_product_photos', ['id' => $id]);
        }

        return $this->renderPage('store_product/photos.html.twig', [
            'product' => $product,
            'form' => $form,
            'locales' => $this->locales()->all(),
            'maxPhotos' => ProductPhotoManager::MAX_PHOTOS,
        ]);
    }

    #[Route('/{id}/photos/{photo}/move', name: 'photo_move', methods: ['POST'], requirements: ['id' => self::ID_PATTERN, 'photo' => self::ID_PATTERN])]
    public function movePhoto(Request $request, int $id, int $photo): Response
    {
        $direction = $request->request->getString('direction') === 'up' ? -1 : 1;

        return $this->photoAction($request, $id, 'store_product.photos.moved', fn () => $this->photoManager()->move($this->products()->find($id), $photo, $direction));
    }

    #[Route('/{id}/photos/{photo}/color', name: 'photo_color', methods: ['POST'], requirements: ['id' => self::ID_PATTERN, 'photo' => self::ID_PATTERN])]
    public function colorPhoto(Request $request, int $id, int $photo): Response
    {
        return $this->photoAction($request, $id, 'store_product.photos.color_saved', fn () => $this->photoManager()->assignColor($this->products()->find($id), $photo, $request->request->getString('color')));
    }

    #[Route('/{id}/photos/{photo}/delete', name: 'photo_delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN, 'photo' => self::ID_PATTERN])]
    public function deletePhoto(Request $request, int $id, int $photo): Response
    {
        return $this->photoAction($request, $id, 'store_product.photos.deleted', fn () => $this->photoManager()->remove($this->products()->find($id), $photo));
    }

    #[Route('/{id}/translations/{locale}', name: 'translation_edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN, 'locale' => self::LOCALE_PATTERN])]
    public function editTranslation(Request $request, int $id, string $locale): Response
    {
        $language = $this->locales()->get($locale);
        $product = $this->products()->find($id);
        $form = $this->createForm(ProductTranslationForm::class, $this->products()->translation($product, $locale));

        if ($this->submit($form, $request, fn (array $data) => $this->products()->saveTranslation($product, $locale, $data))) {
            $this->addFlash('success', 'content.saved');

            return $this->redirectToRoute('admin_store_product_translation_edit', ['id' => $id, 'locale' => $locale]);
        }

        return $this->renderPage('store_product/translation.html.twig', [
            'product' => $product,
            'form' => $form,
            'locale' => $language,
            'locales' => $this->locales()->all(),
            'removable' => $locale !== $this->locales()->source() && $product->getTranslation($locale) !== null,
        ]);
    }

    #[Route('/{id}/translations/{locale}/delete', name: 'translation_delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN, 'locale' => self::LOCALE_PATTERN])]
    public function deleteTranslation(Request $request, int $id, string $locale): Response
    {
        return $this->perform(
            $request,
            'content.removed',
            fn () => $this->products()->removeTranslation($this->products()->find($id), $locale),
            'admin_store_product_edit',
            ['id' => $id],
        );
    }

    #[Route('/{id}/toggle', name: 'toggle', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function toggle(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'store_product.saved',
            fn () => $this->products()->toggle($this->products()->find($id), $request->request->getString('enabled') === '1'),
            'admin_store_product_index',
        );
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function delete(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'store_product.deleted',
            fn () => $this->products()->delete($this->products()->find($id)),
            'admin_store_product_index',
        );
    }

    private function photoAction(Request $request, int $id, string $message, Closure $action): Response
    {
        return $this->perform($request, $message, $action, 'admin_store_product_photos', ['id' => $id]);
    }

    private function photoManager(): ProductPhotoManager
    {
        return $this->get(ProductPhotoManager::class);
    }

    private function products(): ProductManager
    {
        return $this->get(ProductManager::class);
    }
}
