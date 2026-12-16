<?php
/*   __________________________________________________
    |  Obfuscated by YAK Pro - Php Obfuscator  3.0.2   |
    |              on 2026-12-16 02:46:15              |
    |    GitHub: https://github.com/pk-fr/yakpro-po    |
    |__________________________________________________|
*/
 declare (strict_types=1); namespace App\Domain\Lab\Services; use Illuminate\Support\Facades\Cache; class LabFeatureManager { public function isEnabledForBranch(int $branchId = 1): bool { $cacheKey = "\154\151\163\137\x66\145\141\164\x75\162\145\137\x66\154\141\147\x5f\x62\x72\141\156\143\150\x5f{$branchId}"; return (bool) Cache::remember($cacheKey, 3600, function () use ($branchId) { $configured = config("\154\x61\142\x2e\x62\x72\x61\156\143\150\x65\163\x2e{$branchId}\x2e\x65\156\x61\142\x6c\x65\x64"); if ($configured !== null) { return (bool) $configured; } return config("\154\141\142\x2e\145\156\141\x62\x6c\145\144\x5f\x67\154\x6f\x62\141\154\154\171", true); }); } public function setBranchStatus(int $branchId, bool $enabled): void { Cache::put("\x6c\151\x73\137\x66\x65\x61\164\x75\162\x65\x5f\146\154\x61\x67\x5f\142\x72\x61\x6e\143\x68\137{$branchId}", $enabled, 86400 * 30); } }