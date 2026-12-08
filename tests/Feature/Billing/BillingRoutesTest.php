<?php

namespace Tests\Feature\Billing;

use App\Http\Controllers\Billing\InvoiceCandidateController;
use App\Http\Controllers\Billing\InvoiceController;
use App\Http\Controllers\Billing\InvoiceIssuanceController;
use App\Http\Controllers\Billing\InvoicePdfController;
use App\Http\Controllers\Billing\InvoiceSaleController;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as IlluminateRoute;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class BillingRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_expected_billing_routes_are_registered_with_auth_middleware_and_no_out_of_scope_routes(): void
    {
        $expected = [
            'billing.candidates.index' => [
                'uri'        => 'billing/candidates',
                'methods'    => ['GET', 'HEAD'],
                'controller' => InvoiceCandidateController::class . '@index',
            ],
            'billing.invoices.index' => [
                'uri'        => 'billing/invoices',
                'methods'    => ['GET', 'HEAD'],
                'controller' => InvoiceController::class . '@index',
            ],
            'billing.invoices.create' => [
                'uri'        => 'billing/invoices/create',
                'methods'    => ['GET', 'HEAD'],
                'controller' => InvoiceController::class . '@create',
            ],
            'billing.invoices.store' => [
                'uri'        => 'billing/invoices',
                'methods'    => ['POST'],
                'controller' => InvoiceController::class . '@store',
            ],
            'billing.invoices.show' => [
                'uri'        => 'billing/invoices/{invoice}',
                'methods'    => ['GET', 'HEAD'],
                'controller' => InvoiceController::class . '@show',
            ],
            'billing.invoices.edit' => [
                'uri'        => 'billing/invoices/{invoice}/edit',
                'methods'    => ['GET', 'HEAD'],
                'controller' => InvoiceController::class . '@edit',
            ],
            'billing.invoices.preview' => [
                'uri'        => 'billing/invoices/{invoice}/preview',
                'methods'    => ['GET', 'HEAD'],
                'controller' => InvoiceController::class . '@preview',
            ],
            'billing.invoices.pdf' => [
                'uri'        => 'billing/invoices/{invoice}/pdf',
                'methods'    => ['GET', 'HEAD'],
                'controller' => InvoicePdfController::class,
            ],
            'billing.invoices.update' => [
                'uri'        => 'billing/invoices/{invoice}',
                'methods'    => ['PUT', 'PATCH'],
                'controller' => InvoiceController::class . '@update',
            ],
            'billing.invoices.destroy' => [
                'uri'        => 'billing/invoices/{invoice}',
                'methods'    => ['DELETE'],
                'controller' => InvoiceController::class . '@destroy',
            ],
            'billing.invoices.sales.store' => [
                'uri'        => 'billing/invoices/{invoice}/sales',
                'methods'    => ['POST'],
                'controller' => InvoiceSaleController::class . '@store',
            ],
            'billing.invoices.sales.destroy' => [
                'uri'        => 'billing/invoices/{invoice}/sales/{sale}',
                'methods'    => ['DELETE'],
                'controller' => InvoiceSaleController::class . '@destroy',
            ],
            'billing.invoices.issue' => [
                'uri'        => 'billing/invoices/{invoice}/issue',
                'methods'    => ['POST'],
                'controller' => InvoiceIssuanceController::class . '@store',
            ],
        ];

        $routes = Route::getRoutes();
        $billingRoutes = collect($routes->getRoutes())->filter(
            static fn (IlluminateRoute $route): bool => str_starts_with((string) $route->getName(), 'billing.')
        );

        $this->assertCount(count($expected), $billingRoutes);

        foreach ($expected as $name => $spec) {
            $route = $routes->getByName($name);
            $this->assertInstanceOf(IlluminateRoute::class, $route, "Route {$name} wajib terdaftar.");
            $this->assertSame($spec['uri'], $route->uri());
            $this->assertSame($spec['controller'], $route->getActionName());

            foreach ($spec['methods'] as $verb) {
                $this->assertContains($verb, $route->methods());
            }

            $middlewares = $route->gatherMiddleware();
            $this->assertContains('web', $middlewares);
            $this->assertContains('auth', $middlewares);
        }

        // Pastikan tidak ada rute cancellation/void, pembayaran, atau surat pengantar di luar scope P6.1
        $forbiddenFragments = ['cancel', 'void', 'payment', 'cover-letter'];
        foreach ($billingRoutes as $route) {
            foreach ($forbiddenFragments as $fragment) {
                $this->assertFalse(
                    str_contains($route->uri(), $fragment) || str_contains((string) $route->getName(), $fragment),
                    "Rute out-of-scope '{$route->uri()}' ({$route->getName()}) tidak boleh terdaftar pada P5.4."
                );
            }
        }
    }

    public function test_unauthenticated_requests_are_rejected_for_all_billing_routes(): void
    {
        // Web requests -> redirect ke login
        $this->get(route('billing.candidates.index'))->assertRedirect(route('login'));
        $this->get(route('billing.invoices.index'))->assertRedirect(route('login'));
        $this->get(route('billing.invoices.create'))->assertRedirect(route('login'));
        $this->get(route('billing.invoices.show', 1))->assertRedirect(route('login'));
        $this->get(route('billing.invoices.edit', 1))->assertRedirect(route('login'));
        $this->get(route('billing.invoices.preview', 1))->assertRedirect(route('login'));
        $this->get(route('billing.invoices.pdf', 1))->assertRedirect(route('login'));
        $this->post(route('billing.invoices.store'), [])->assertRedirect(route('login'));
        $this->put(route('billing.invoices.update', 1), [])->assertRedirect(route('login'));
        $this->patch(route('billing.invoices.update', 1), [])->assertRedirect(route('login'));
        $this->delete(route('billing.invoices.destroy', 1))->assertRedirect(route('login'));
        $this->post(route('billing.invoices.sales.store', 1), [])->assertRedirect(route('login'));
        $this->delete(route('billing.invoices.sales.destroy', [1, 1]))->assertRedirect(route('login'));
        $this->post(route('billing.invoices.issue', 1), [])->assertRedirect(route('login'));

        // JSON requests -> HTTP 401
        $this->getJson(route('billing.candidates.index'))->assertStatus(401);
        $this->getJson(route('billing.invoices.index'))->assertStatus(401);
        $this->getJson(route('billing.invoices.show', 1))->assertStatus(401);
        $this->postJson(route('billing.invoices.store'), [])->assertStatus(401);
        $this->patchJson(route('billing.invoices.update', 1), [])->assertStatus(401);
        $this->deleteJson(route('billing.invoices.destroy', 1))->assertStatus(401);
        $this->postJson(route('billing.invoices.sales.store', 1), [])->assertStatus(401);
        $this->deleteJson(route('billing.invoices.sales.destroy', [1, 1]))->assertStatus(401);
        $this->postJson(route('billing.invoices.issue', 1), [])->assertStatus(401);
    }
}

