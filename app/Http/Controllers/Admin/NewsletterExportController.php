<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NewsletterExportController extends Controller
{
    public function __invoke(Request $request): StreamedResponse
    {
        Log::notice('newsletter.exported', ['user_id' => $request->user()->id]);

        return response()->streamDownload(function () {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Email', 'Joined'], escape: '');

            foreach (NewsletterSubscriber::orderBy('id')->lazy() as $subscriber) {
                // An address may legally start with = or +, which a spreadsheet would run as a formula.
                $address = preg_replace('/^(?=[=+\-@])/', "'", $subscriber->email);
                fputcsv($file, [$address, $subscriber->created_at->toDateString()], escape: '');
            }

            fclose($file);
        }, 'newsletter.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
