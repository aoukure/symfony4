<?php

namespace App\Controller;

use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class WarehouseController extends AbstractController
{
    public function __construct(
        private readonly Connection $connection,
    ) {
    }

    #[Route('/products', name: 'product_index')]
    public function index(): Response
    {
        $products = $this->connection->fetchAllAssociative(<<<'SQL'
            SELECT p.id, p.name, p.description, p.price, p.weight, w.name AS warehouse_name
            FROM products p
            JOIN warehouses w ON w.id = p.warehouse_id
            ORDER BY p.id
        SQL);

        return $this->render('warehouse/products.html.twig', [
            'products' => $products,
        ]);
    }

    #[Route('/warehouses', name: 'warehouse_index')]
    public function warehouses(): Response
    {
        $warehouses = $this->connection->fetchAllAssociative(<<<'SQL'
            SELECT w.id, w.name, w.address, COUNT(p.id) AS products_count
            FROM warehouses w
            LEFT JOIN products p ON p.warehouse_id = w.id
            GROUP BY w.id, w.name, w.address
            ORDER BY w.id
        SQL);

        return $this->render('warehouse/warehouses.html.twig', [
            'warehouses' => $warehouses,
        ]);
    }

    #[Route('/products/add', name: 'product_add', methods: ['GET', 'POST'])]
    public function add(Request $request): Response
    {
        $warehouses = $this->connection->fetchAllAssociative(
            'SELECT id, name FROM warehouses ORDER BY id'
        );

        if ($request->isMethod('POST')) {
            $this->connection->executeStatement(
                'INSERT INTO products (name, description, price, weight, warehouse_id)
                 VALUES (:name, :description, :price, :weight, :warehouse_id)',
                [
                    'name' => $request->request->get('name'),
                    'description' => $request->request->get('description'),
                    'price' => $request->request->get('price'),
                    'weight' => $request->request->get('weight'),
                    'warehouse_id' => $request->request->get('warehouse_id'),
                ]
            );

            return $this->redirectToRoute('product_index');
        }

        return $this->render('warehouse/add.html.twig', [
            'warehouses' => $warehouses,
        ]);
    }
}
