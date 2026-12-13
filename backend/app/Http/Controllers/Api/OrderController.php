<?php

namespace App\Http\Controllers\Api;

use App\Actions\ConfirmPayment;
use App\Actions\HandleMidtransStatus;
use App\Actions\PlaceOrder;
use App\Actions\QuoteCheckout;
use App\Actions\StartPayment;
use App\Actions\SubmitReview;
use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Address;
use App\Models\Delivery;
use App\Models\Order;
use App\Services\MidtransGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function quote(Request $request, QuoteCheckout $quote): array
    {
        [$address, $deliveries] = $this->validated($request);

        return $quote->handle($address, $deliveries);
    }

    public function store(Request $request, PlaceOrder $place): JsonResponse
    {
        [$address, $deliveries] = $this->validated($request);

        return response()->json($this->present($place->handle($request->user(), $address, $deliveries)), 201);
    }

    public function index(Request $request): array
    {
        $page = $request->user()->orders()->with(OrderResource::RELATIONS)->latest('id')->paginate(10);

        return ['data' => OrderResource::collection($page->items()), 'page' => $page->currentPage(), 'last_page' => $page->lastPage()];
    }

    public function show(Order $order): OrderResource
    {
        return $this->present($order);
    }

    public function pay(Order $order, StartPayment $start): array
    {
        $payment = $start->handle($order);

        return ['simulated' => $payment->provider === 'simulator', 'redirect_url' => $payment->redirect_url];
    }

    /** Simulator pembayaran. Tidak tersedia di luar lokal atau jika Midtrans aktif. */
    public function simulate(Order $order, MidtransGateway $gateway, StartPayment $start, ConfirmPayment $confirm): OrderResource
    {
        abort_unless($gateway->isSimulated(), 404);
        $confirm->handle($start->handle($order), 'simulator');

        return $this->present($order->refresh());
    }

    /** Tanya status langsung ke Midtrans dari server, untuk saat webhook belum sampai. */
    public function sync(Order $order, MidtransGateway $gateway, HandleMidtransStatus $handler): OrderResource
    {
        $payment = $order->payments()->where('provider', 'midtrans')->whereNull('paid_at')->latest('id')->first();

        if ($payment && $gateway->isConfigured() && $status = $gateway->status($payment->reference)) {
            $handler->handle($status);
        }

        return $this->present($order->refresh());
    }

    public function review(Request $request, Delivery $delivery, SubmitReview $submit): JsonResponse
    {
        $data = $request->validate([
            'menu_id' => ['required', 'integer'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);
        $submit->handle($delivery, $data['menu_id'], $data['rating'], $data['comment'] ?? null);

        return response()->json(['message' => 'Terima kasih atas ulasan Anda.'], 201);
    }

    private function present(Order $order): OrderResource
    {
        return new OrderResource($order->load(OrderResource::RELATIONS));
    }

    /** @return array{Address, array} */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'address_id' => ['required', 'integer'],
            'deliveries' => ['required', 'array', 'min:1', 'max:20'],
            'deliveries.*.date' => ['required', 'date_format:Y-m-d'],
            'deliveries.*.slot' => ['required', 'string'],
            'deliveries.*.items' => ['required', 'array', 'min:1', 'max:30'],
            'deliveries.*.items.*.menu_id' => ['required', 'integer'],
            'deliveries.*.items.*.qty' => ['required', 'integer', 'between:1,100'],
        ]);

        return [$request->user()->addresses()->with('zone')->findOrFail($data['address_id']), $data['deliveries']];
    }
}
