<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Branch;
use Mike42\Escpos\Printer;
use Mike42\Escpos\PrintConnectors\DummyPrintConnector;
use Mike42\Escpos\CapabilityProfile;

class PrinterService {
    /**
     * Generate KOT (Kitchen Order Ticket)
     * This returns the raw commands for the printer.
     */
    public static function generateKOT(Order $order) {
        $connector = new DummyPrintConnector();
        $printer = new Printer($connector);

        // Header
        $printer->setJustification(Printer::JUSTIFY_CENTER);
        $printer->selectPrintMode(Printer::MODE_DOUBLE_WIDTH | Printer::MODE_DOUBLE_HEIGHT);
        $printer->text("KITCHEN TICKET\n");
        $printer->selectPrintMode();
        $printer->text("--------------------------------\n");
        $printer->setJustification(Printer::JUSTIFY_LEFT);
        $printer->text("Order: " . $order->order_number . "\n");
        $printer->text("Type: " . strtoupper($order->order_type) . "\n");
        if($order->table) {
            $printer->text("Table: " . $order->table->name . "\n");
        }
        $printer->text("Time: " . $order->created_at->format('H:i A') . "\n");
        $printer->text("--------------------------------\n");

        // Items
        $printer->setEmphasis(true);
        foreach ($order->items as $item) {
            $printer->text(sprintf('%-2s x %-25s' . "\n", $item->quantity, $item->product_name));
            if ($item->notes) {
                $printer->setEmphasis(false);
                $printer->text("   * " . $item->notes . "\n");
                $printer->setEmphasis(true);
            }
        }
        $printer->setEmphasis(false);

        $printer->text("--------------------------------\n");
        $printer->cut();
        
        $data = $connector->getData();
        $printer->close();
        return $data;
    }

    /**
     * Generate Customer Receipt
     */
    public static function generateReceipt(Order $order) {
        $connector = new DummyPrintConnector();
        $printer = new Printer($connector);
        $branch = $order->branch;

        // Branding
        $printer->setJustification(Printer::JUSTIFY_CENTER);
        $printer->selectPrintMode(Printer::MODE_DOUBLE_WIDTH);
        $printer->text($branch->name . "\n");
        $printer->selectPrintMode();
        $printer->text($branch->address . "\n");
        $printer->text("Phone: " . $branch->phone . "\n");
        if ($branch->gst_number) {
            $printer->text("GST: " . $branch->gst_number . "\n");
        }
        $printer->text("--------------------------------\n");

        // Order Info
        $printer->setJustification(Printer::JUSTIFY_LEFT);
        $printer->text("Bill #: " . $order->order_number . "\n");
        $printer->text("Date: " . $order->created_at->format('d-M-Y H:i') . "\n");
        $printer->text("Cashier: " . $order->user->name . "\n");
        $printer->text("--------------------------------\n");

        // Table Header
        $printer->text(sprintf('%-18s %3s %10s' . "\n", "Item", "Qty", "Amount"));
        $printer->text("--------------------------------\n");

        // Items
        foreach ($order->items as $item) {
            $printer->text(sprintf('%-18s %3s %10s' . "\n", 
                substr($item->product_name, 0, 18), 
                $item->quantity, 
                number_format($item->total_amount, 2)
            ));
        }

        $printer->text("--------------------------------\n");
        $printer->setEmphasis(true);
        $printer->text(sprintf('%-22s %10s' . "\n", "SUBTOTAL", number_format($order->total_amount, 2)));
        $printer->text(sprintf('%-22s %10s' . "\n", "TAX", number_format($order->tax_amount, 2)));
        $printer->selectPrintMode(Printer::MODE_DOUBLE_WIDTH);
        $printer->text(sprintf('%-11s %10s' . "\n", "TOTAL", number_format($order->payable_amount, 2)));
        $printer->selectPrintMode();
        $printer->setEmphasis(false);
        $printer->text("--------------------------------\n");

        // Footer
        $printer->setJustification(Printer::JUSTIFY_CENTER);
        $printer->text("Thank you for dining with us!\n");
        $printer->text("Visit again soon.\n");
        $printer->feed(2);
        $printer->cut();

        $data = $connector->getData();
        $printer->close();
        return $data;
    }
}
