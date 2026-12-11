<?php declare (strict_types=1);

/**
 * Ojol service — delivery-platform commission reversal calculator.
 * --
 * Given a gross order amount and a commission %, computes the fee and
 * the net amount the merchant actually receives. Also reverses: given
 * a target net, computes the gross needed to hit it.
 *
 * @package     NanoRADF
 * @author      RADLabs Development Team
 * @copyright   Radlabs Studio (c) 1986 - 2026
 * @since       0.0.1
 */

namespace App\Services;

if (!defined ('basepath'))
{
    try {exit (@require dirname (__DIR__, 2).DIRECTORY_SEPARATOR.'.errors');}
    catch (\Throwable $e){$file = basename (__FILE__); exit("404 Forbidden {$file}");}
}

final class OjolService extends BaseService
{
    /**
     * Forward calc: gross → fee + net.
     *
     * @param int   $gross
     * @param float $commissionPct 0..100
     * @return array{gross:string, fee:string, net:string, fee_raw:int, net_raw:int, pct:float}
     */
    public function forward (int $gross, float $commissionPct): array
    {
        $pct = max (0.0, min ($commissionPct, 100.0));
        $fee = (int) round ($gross * $pct / 100);

        return [
            'gross'     => $this->rupiah ($gross),
            'fee'       => $this->rupiah ($fee),
            'net'       => $this->rupiah ($gross - $fee),
            'gross_raw' => $gross,
            'fee_raw'   => $fee,
            'net_raw'   => $gross - $fee,
            'pct'       => $pct,
        ];
    }

    /**
     * Reverse calc: target net → gross needed.
     *
     * @param int   $targetNet
     * @param float $commissionPct 0..100 (exclusive of 100)
     * @return array{gross:string, fee:string, net:string, gross_raw:int, fee_raw:int, pct:float}
     */
    public function reverse (int $targetNet, float $commissionPct): array
    {
        $pct = max (0.0, min ($commissionPct, 99.9));
        $gross = $pct >= 100.0 ? 0 : (int) ceil ($targetNet / (1 - $pct / 100));
        $fee = $gross - $targetNet;

        return [
            'gross'     => $this->rupiah ($gross),
            'fee'       => $this->rupiah ($fee),
            'net'       => $this->rupiah ($targetNet),
            'gross_raw' => $gross,
            'fee_raw'   => $fee,
            'net_raw'   => $targetNet,
            'pct'       => $pct,
        ];
    }

    private function rupiah (int $v): string
    {
        return 'Rp' . number_format ($v, 0, ',', '.');
    }
}
