<?php

namespace App\Support;

use App\Models\Article;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

/** Pembuat .docx, .xlsx, dan paket ZIP tanpa pustaka tambahan. */
class Berkas
{
    private static function x(?string $s): string
    {
        return htmlspecialchars(preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', (string) $s), ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private static function zip(array $isi): string
    {
        $f = tempnam(sys_get_temp_dir(), 'koben');
        $z = new ZipArchive;
        $z->open($f, ZipArchive::OVERWRITE);
        foreach ($isi as $n => $d) $z->addFromString($n, $d);
        $z->close();
        $o = file_get_contents($f);
        unlink($f);

        return $o;
    }

    /** @param array<int, array{0:string,1:string}> $par [gaya, teks]; gaya: Judul, Meta, Isi */
    public static function docx(array $par): string
    {
        $h = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $w = 'xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"';
        $b = '';
        foreach ($par as [$g, $t]) $b .= '<w:p><w:pPr><w:pStyle w:val="'.$g.'"/></w:pPr><w:r><w:t xml:space="preserve">'.self::x($t).'</w:t></w:r></w:p>';
        $st = fn ($id, $sz, $x = '') => '<w:style w:type="paragraph" w:styleId="'.$id.'"><w:name w:val="'.$id.'"/><w:pPr><w:spacing w:after="160"/></w:pPr><w:rPr>'.$x.'<w:sz w:val="'.$sz.'"/></w:rPr></w:style>';

        return self::zip([
            '[Content_Types].xml' => $h.'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/><Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/></Types>',
            '_rels/.rels' => $h.'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>',
            'word/_rels/document.xml.rels' => $h.'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>',
            'word/styles.xml' => $h.'<w:styles '.$w.'>'.$st('Judul', 36, '<w:b/>').$st('Meta', 20, '<w:color w:val="4A5A78"/>').$st('Isi', 24).'</w:styles>',
            'word/document.xml' => $h.'<w:document '.$w.'><w:body>'.$b.'<w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1440" w:right="1440" w:bottom="1440" w:left="1440"/></w:sectPr></w:body></w:document>',
        ]);
    }

    /** @param array<int, array<int, string|int|float|null>> $baris Baris pertama adalah judul kolom. */
    public static function xlsx(string $nama, array $baris): string
    {
        $h = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $r = '';
        foreach ($baris as $i => $b) {
            $r .= '<row r="'.($i + 1).'">';
            foreach (array_values($b) as $j => $v) {
                $s = $i === 0 ? ' s="1"' : '';
                $sel = ' r="'.self::kolom($j).($i + 1).'"'.$s;
                $r .= is_int($v) || is_float($v) ? "<c$sel><v>$v</v></c>" : "<c$sel t=\"inlineStr\"><is><t xml:space=\"preserve\">".self::x($v).'</t></is></c>';
            }
            $r .= '</row>';
        }
        $ns = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $rel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

        return self::zip([
            '[Content_Types].xml' => $h.'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>',
            '_rels/.rels' => $h.'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="'.$rel.'/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/_rels/workbook.xml.rels' => $h.'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="'.$rel.'/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="'.$rel.'/styles" Target="styles.xml"/></Relationships>',
            'xl/workbook.xml' => $h.'<workbook xmlns="'.$ns.'" xmlns:r="'.$rel.'"><sheets><sheet name="'.self::x(mb_substr($nama, 0, 31)).'" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/styles.xml' => $h.'<styleSheet xmlns="'.$ns.'"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border/></borders><cellStyleXfs count="1"><xf/></cellStyleXfs><cellXfs count="2"><xf fontId="0" xfId="0"/><xf fontId="1" xfId="0" applyFont="1"/></cellXfs></styleSheet>',
            'xl/worksheets/sheet1.xml' => $h.'<worksheet xmlns="'.$ns.'"><cols><col min="1" max="1" width="26" customWidth="1"/><col min="2" max="20" width="14" customWidth="1"/></cols><sheetData>'.$r.'</sheetData></worksheet>',
        ]);
    }

    private static function kolom(int $i): string
    {
        return $i < 26 ? chr(65 + $i) : chr(64 + intdiv($i, 26)).chr(65 + $i % 26);
    }

    public static function namaNaskah(Article $a): string
    {
        $r = preg_replace('/[^A-Za-z0-9]+/', '-', str_replace('&', 'dan', $a->rubric->name));

        $pos = $a->position ? array_search($a->position, array_keys(Article::POSISI)) + 1 .'-'.str_replace(' ', '-', $a->positionText()).'_' : '';

        return sprintf('H%02d_%s%s_%s', $a->pageNo(), $pos, trim($r, '-'), Str::limit(Str::slug($a->title), 60, '') ?: 'naskah-'.$a->id);
    }

    /** Paket untuk layouter: naskah .docx, foto asli, dan keterangan foto. Mengembalikan path berkas sementara. */
    public static function paket(iterable $naskah): string
    {
        $f = tempnam(sys_get_temp_dir(), 'paket');
        $z = new ZipArchive;
        $z->open($f, ZipArchive::OVERWRITE);
        foreach ($naskah as $a) {
            $n = self::namaNaskah($a);
            if ($z->locateName("$n/$n.docx") !== false) $n .= '-'.$a->id;
            $par = [['Judul', $a->title], ['Meta', $a->rubric->name.', '.$a->placeText().'. Penulis: '.$a->user->name.($a->editor ? '. Editor: '.$a->editor->name : '')]];
            if ($a->source) $par[] = ['Meta', 'Narasumber: '.$a->source];
            foreach (preg_split('/\R+/u', trim((string) $a->body)) as $p) if (trim($p) !== '') $par[] = ['Isi', trim($p)];
            $ket = '';
            foreach ($a->photos as $i => $p) {
                $fn = sprintf('%s_foto%02d.%s', $n, $i + 1, strtolower(pathinfo($p->path, PATHINFO_EXTENSION)));
                if (Storage::exists($p->path)) $z->addFile(Storage::path($p->path), "$n/$fn");
                $ket .= $fn."\r\nKeterangan: ".($p->caption ?: '-')."\r\nFotografer: ".($p->photographer ?: '-')."\r\n\r\n";
            }
            $z->addFromString("$n/$n.docx", self::docx($par));
            if ($ket) $z->addFromString("$n/{$n}_keterangan-foto.txt", $ket);
        }
        $z->close();

        return $f;
    }
}
