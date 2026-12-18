<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Controller\AdminBaseController;
use App\Dashboard\Search\AdminSearch;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;

#[Route('/search', name: 'search_')]
class SearchController extends AdminBaseController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $query = trim($request->query->getString('q'));

        return $this->renderPage('search/index.html.twig', [
            'query' => $query,
            'tooShort' => $query !== '' && mb_strlen($query) < AdminSearch::MIN_LENGTH,
            'results' => $this->get(AdminSearch::class)->search($query),
        ]);
    }
}
