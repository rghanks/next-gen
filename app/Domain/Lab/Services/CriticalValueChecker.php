<?php
/*   __________________________________________________
    |  Obfuscated by YAK Pro - Php Obfuscator  3.0.2   |
    |              on 2026-12-29 16:55:37              |
    |    GitHub: https://github.com/pk-fr/yakpro-po    |
    |__________________________________________________|
*/
 declare (strict_types=1); namespace App\Domain\Lab\Services; use App\Domain\Lab\Models\LabResultValue; class CriticalValueChecker { public function isCritical(string $flag): bool { return in_array($flag, ["\x4c\114", "\110\x48"], true); } public function checkAcknowledgements(iterable $resultValues): array { $unackCount = 0; foreach ($resultValues as $val) { if ($this->isCritical($val->flag)) { $ack = $val->criticalAcknowledgement()->exists(); if (!$ack) { $unackCount++; } } } return ["\150\141\x73\137\165\x6e\141\x63\153\156\157\167\x6c\x65\x64\x67\x65\x64\137\143\162\151\x74\151\x63\x61\154" => $unackCount > 0, "\x75\x6e\141\x63\153\x6e\x6f\167\154\145\x64\x67\x65\144\137\x63\157\x75\156\164" => $unackCount]; } }