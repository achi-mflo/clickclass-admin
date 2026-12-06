<?php

namespace App\Http\Controllers;

use App\Enums\OrderKind;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Support\ShippingLabels;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ShippingLabelController extends Controller
{
    public function __construct(private readonly ShippingLabels $labels) {}

    /**
     * ใบปะหน้าพัสดุ A6 ของออเดอร์หนังสือ เปิดในเบราว์เซอร์เพื่อพิมพ์
     */
    public function show(Order $order): Response
    {
        abort_unless($order->canPrintShippingLabel(), 422, 'ปริ้นใบปะหน้าได้เฉพาะออเดอร์หนังสือที่สถานะสำเร็จ');

        return response($this->labels->pdf([$order]), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="shipping-label-'.$order->order_no.'.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * ใบปะหน้าหลายออเดอร์ใน PDF เดียว (หนึ่งออเดอร์ต่อหนึ่งหน้า A6)
     */
    public function bulk(Request $request): Response
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer', 'distinct'],
        ], [], [
            'ids' => 'ออเดอร์',
        ]);

        $orders = Order::query()
            ->with(['items', 'latestPayment', 'user'])
            ->where('kind', OrderKind::Book->value)
            ->where('requires_shipping', true)
            ->where('status', OrderStatus::Completed->value)
            ->whereIn('id', $data['ids'])
            ->orderBy('id')
            ->get();

        abort_if($orders->isEmpty(), 422, 'ไม่มีออเดอร์ที่พิมพ์ใบปะหน้าได้ (ต้องเป็นออเดอร์หนังสือสถานะสำเร็จ)');

        $missing = collect($data['ids'])->diff($orders->pluck('id'))->values();
        abort_if(
            $missing->isNotEmpty(),
            422,
            'มีออเดอร์ที่พิมพ์ไม่ได้ (ต้องเป็นออเดอร์หนังสือสถานะสำเร็จ): '.$missing->implode(', ')
        );

        $filename = $orders->count() === 1
            ? 'shipping-label-'.$orders->first()->order_no.'.pdf'
            : 'shipping-labels-'.$orders->count().'.pdf';

        return response($this->labels->pdf($orders), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
