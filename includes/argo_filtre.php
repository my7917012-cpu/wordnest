<?php
/** Returns true when user-submitted text contains a blocked profanity or insult. */
function wordnestArgoVarMi(PDO $db, int $kullaniciId, string $icerikTuru, string ...$metinler): bool
{
    static $yasakliKelimeler = [
        'amk', 'aq', 'amina', 'amına', 'aminakoyayim', 'amınakoyayım', 'amkoyayim', 'amkoyayım', 'amcik', 'amcık', 'amcigi', 'amcığı',
        'amcik agizli', 'amcık ağızlı', 'amcikagizli', 'amcikağizli',
        'oc', 'oç', 'orosbu', 'orusbu', 'orosbu cocugu', 'orusbu cocugu', 'orosbucocugu', 'orusbucocugu',
        'orospu', 'orospucocugu', 'pic', 'piç', 'piclik', 'pezevenk', 'kahpe',
        'sik', 'sikerim', 'sikim', 'sikik', 'sikici', 'sikme', 'sikmek',
        'sikti', 'siktim', 'siktir', 'sikeyim', 'sikiyor', 'sikin',
        'yarrak', 'yarak', 'göt', 'götveren', 'ibne', 'yavsak', 'gavat',
        'gerizekali', 'gerizekalı', 'salak', 'aptal', 'serefsiz'
    ];
    // Keep dotless ı and ö distinct so ordinary words such as "sık" are not blocked as profanity.
    $ceviri = ['ş' => 's', 'Ş' => 's', 'ğ' => 'g', 'Ğ' => 'g', 'ü' => 'u', 'Ü' => 'u', 'ç' => 'c', 'Ç' => 'c'];
    $leet = ['0' => 'o', '1' => 'i', '3' => 'e', '4' => 'a', '5' => 's', '7' => 't', '@' => 'a', '$' => 's', '!' => 'i'];

    try {
        $kelimeSorgu = $db->query('SELECT kelime FROM yasakli_kelimeler WHERE aktif = 1');
        foreach ($kelimeSorgu->fetchAll(PDO::FETCH_COLUMN) as $kelime) {
            $kelime = preg_replace('/[^\\p{L}\\p{N}]+/u', '', strtr(mb_strtolower((string) $kelime, 'UTF-8'), $ceviri)) ?? '';
            if ($kelime !== '') $yasakliKelimeler[] = $kelime;
        }
    } catch (Throwable $e) {
        // The built-in list still applies if an older database has no editable word list.
    }

    foreach ($metinler as $metin) {
        $metin = mb_strtolower($metin, 'UTF-8');
        $metin = strtr($metin, $ceviri);
        $metin = strtr($metin, $leet);
        $metin = preg_replace('/(.)\\1{2,}/u', '$1$1', $metin) ?? $metin;
        foreach ($yasakliKelimeler as $kelime) {
            $kelime = preg_replace('/[^\\p{L}\\p{N}]+/u', '', strtr(mb_strtolower((string) $kelime, 'UTF-8'), $ceviri)) ?? '';
            if ($kelime === '') continue;
            $harfler = preg_split('//u', $kelime, -1, PREG_SPLIT_NO_EMPTY);
            $desen = implode('[^\\p{L}\\p{N}]*', array_map(static fn($harf) => preg_quote($harf, '/'), $harfler));
            if (preg_match('/(?<![\\p{L}\\p{N}])' . $desen . '(?![\\p{L}\\p{N}])/u', $metin)) {
                wnCallProcedure($db, 'sp_log_profanity_block', [$kullaniciId ?: null, $icerikTuru]);
                return true;
            }
        }
    }
    return false;
}
