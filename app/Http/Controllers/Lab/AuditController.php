<?php
/*   __________________________________________________
    |  Obfuscated by YAK Pro - Php Obfuscator  3.0.2   |
    |              on 2026-12-29 16:55:34              |
    |    GitHub: https://github.com/pk-fr/yakpro-po    |
    |__________________________________________________|
*/
 declare (strict_types=1); namespace App\Http\Controllers\Lab; use App\Domain\Lab\Models\LabOrderEvent; use App\Http\Controllers\Controller; use Illuminate\Http\Request; use Illuminate\View\View; class AuditController extends Controller { public function index(Request $request): View { $orderId = $request->input("\x6f\162\x64\145\x72\x5f\x69\144"); $query = LabOrderEvent::with(["\x6f\x72\x64\x65\x72\56\x70\x61\164\x69\145\x6e\x74", "\x75\x73\145\162"])->latest("\151\144"); if ($orderId) { $query->where("\x6f\x72\x64\145\162\137\151\144", (int) $orderId); } $events = $query->paginate(30); return view("\154\x61\142\56\141\165\x64\x69\x74\x2e\x69\x6e\144\145\x78", ["\145\x76\145\x6e\x74\163" => $events, "\157\162\x64\145\x72\x49\144" => $orderId]); } }