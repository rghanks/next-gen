<?php
/*   __________________________________________________
    |  Obfuscated by YAK Pro - Php Obfuscator  3.0.2   |
    |              on 2026-12-16 02:46:13              |
    |    GitHub: https://github.com/pk-fr/yakpro-po    |
    |__________________________________________________|
*/
 declare (strict_types=1); namespace App\Http\Controllers\Lab; use App\Domain\Lab\Models\LabOrderEvent; use App\Http\Controllers\Controller; use Illuminate\Http\Request; use Illuminate\View\View; class AuditController extends Controller { public function index(Request $request): View { $orderId = $request->input("\x6f\x72\144\x65\162\x5f\x69\144"); $query = LabOrderEvent::with(["\x6f\x72\144\145\162\x2e\160\141\x74\x69\x65\x6e\x74", "\x75\163\145\162"])->latest("\x69\x64"); if ($orderId) { $query->where("\157\x72\144\145\162\137\x69\144", (int) $orderId); } $events = $query->paginate(30); return view("\x6c\141\x62\56\x61\x75\x64\151\x74\56\151\x6e\144\145\x78", ["\x65\166\x65\156\164\163" => $events, "\x6f\x72\x64\x65\162\111\x64" => $orderId]); } }