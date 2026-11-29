<?php

namespace App\Core;

final class CsvPriceList
{
    private const NAME_HEADERS = ['item', 'name', 'service', 'product', 'item name', 'dish', 'menu item'];

    private const PRICE_HEADERS = ['price', 'rate', 'amount', 'cost', 'mrp', 'price inr'];

    private const TYPE_HEADERS = ['type', 'kind'];

    /**
     * @return array<int, array{fact_key:string, item_label:?string, value:string, confidence:string, evidence:string}>
     */
    public static function parse(string $csv, int $maxRows = 200): array
    {
        $csv = preg_replace('/^\xEF\xBB\xBF/', '', $csv) ?? $csv;
        if (! mb_check_encoding($csv, 'UTF-8')) {
            $csv = mb_convert_encoding($csv, 'UTF-8', 'Windows-1252');
        }
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $csv);
        rewind($stream);

        $header = fgetcsv($stream, null, ',', '"', '') ?: [];
        $header = array_map(fn ($h) => FactNormalizer::text((string) $h), $header);
        $find = function (array $options) use ($header) {
            foreach ($header as $i => $h) {
                if (in_array($h, $options, true)) {
                    return $i;
                }
            }

            return null;
        };
        $nameCol = $find(self::NAME_HEADERS);
        $priceCol = $find(self::PRICE_HEADERS);
        $typeCol = $find(self::TYPE_HEADERS);
        if ($nameCol === null || $priceCol === null) {
            fclose($stream);

            return [];
        }
        $defaultType = $header[$nameCol] === 'service' ? 'service' : 'product';

        $facts = [];
        $rows = 0;
        while ($rows++ < $maxRows && ($row = fgetcsv($stream, null, ',', '"', '')) !== false) {
            $name = trim((string) ($row[$nameCol] ?? ''));
            $price = trim((string) ($row[$priceCol] ?? ''));
            if ($name === '' || mb_strlen($name) > 150) {
                continue;
            }
            $type = $typeCol !== null ? strtolower(trim((string) ($row[$typeCol] ?? ''))) : '';
            $type = in_array($type, ['service', 'product'], true) ? $type : $defaultType;
            $evidence = 'CSV row '.($rows + 1);
            $facts[] = ['fact_key' => $type, 'item_label' => null, 'value' => $name, 'confidence' => 'high', 'evidence' => $evidence];
            if ($price !== '' && preg_match('/\d/', $price) && mb_strlen($price) <= 60) {
                $facts[] = ['fact_key' => 'price', 'item_label' => $name, 'value' => $price, 'confidence' => 'high', 'evidence' => $evidence];
            }
        }
        fclose($stream);

        return $facts;
    }
}
