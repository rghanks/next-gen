<?php
/*   __________________________________________________
    |  Obfuscated by YAK Pro - Php Obfuscator  3.0.2   |
    |              on 2026-12-29 16:55:37              |
    |    GitHub: https://github.com/pk-fr/yakpro-po    |
    |__________________________________________________|
*/
 declare (strict_types=1); namespace App\Domain\Lab\Services; use Illuminate\Support\Facades\Cache; class LabFeatureManager { public function isEnabledForBranch(int $branchId = 1): bool { $cacheKey = "\x6c\151\163\137\x66\x65\x61\x74\165\x72\x65\x5f\x66\x6c\x61\147\137\x62\162\141\x6e\143\x68\x5f{$branchId}"; return (bool) Cache::remember($cacheKey, 3600, function () use ($branchId) { $configured = config("\154\141\142\x2e\142\x72\141\156\x63\150\x65\x73\56{$branchId}\x2e\145\156\141\142\x6c\145\x64"); if ($configured !== null) { return (bool) $configured; } return config("\x6c\x61\x62\x2e\x65\156\141\x62\x6c\x65\144\137\147\x6c\157\x62\x61\154\x6c\171", true); }); } public function setBranchStatus(int $branchId, bool $enabled): void { Cache::put("\x6c\x69\x73\137\146\x65\141\164\x75\x72\145\x5f\146\154\141\147\137\142\x72\141\x6e\x63\150\x5f{$branchId}", $enabled, 86400 * 30); } }