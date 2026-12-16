<?php
/*   __________________________________________________
    |  Obfuscated by YAK Pro - Php Obfuscator  3.0.2   |
    |              on 2026-12-16 02:46:15              |
    |    GitHub: https://github.com/pk-fr/yakpro-po    |
    |__________________________________________________|
*/
 declare (strict_types=1); namespace App\Domain\Lab\Services; use App\Domain\Lab\Models\LabResultValue; class CriticalValueChecker { public function isCritical(string $flag): bool { return in_array($flag, ["\114\x4c", "\x48\x48"], true); } public function checkAcknowledgements(iterable $resultValues): array { $unackCount = 0; foreach ($resultValues as $val) { if ($this->isCritical($val->flag)) { $ack = $val->criticalAcknowledgement()->exists(); if (!$ack) { $unackCount++; } } } return ["\x68\x61\163\x5f\165\x6e\x61\x63\153\x6e\x6f\x77\154\x65\x64\x67\145\144\x5f\143\162\151\164\151\143\141\x6c" => $unackCount > 0, "\165\156\141\x63\x6b\x6e\x6f\x77\154\x65\144\147\145\144\x5f\x63\x6f\165\156\x74" => $unackCount]; } }