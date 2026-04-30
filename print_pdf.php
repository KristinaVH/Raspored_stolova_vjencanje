<?php
session_start();
require 'config.php';
require_once 'tcpdf/tcpdf.php';

$uid = $_SESSION['uid'];

$stmt = $pdo->prepare("SELECT * FROM tables WHERE user_id=? ORDER BY position ASC, id ASC");
$stmt->execute([$uid]);
$tables = $stmt->fetchAll(PDO::FETCH_ASSOC);

$mladenacki = null;
$ostali = [];

foreach ($tables as $t) {
    $name = strtolower(trim($t['name']));
    if ($name === 'mladenacki stol' || $name === 'mladenački stol') {
        $mladenacki = $t;
    } else {
        $ostali[] = $t;
    }
}

$stmt = $pdo->prepare("SELECT * FROM guests WHERE user_id=?");
$stmt->execute([$uid]);
$guests = $stmt->fetchAll(PDO::FETCH_ASSOC);

usort($guests, function($a, $b){
    $pa = explode(" ", trim($a['name']));
    $pb = explode(" ", trim($b['name']));
    return strtolower(end($pa)) <=> strtolower(end($pb));
});

$byTable = [];
foreach ($guests as $g) {
    $byTable[$g['table_id']][] = $g;
}

class CleanPDF extends TCPDF {
    public function Header() {}
    public function Footer() {}
}

$pdf = new CleanPDF('P', 'mm', 'A4', true, 'UTF-8', false);
$pdf->SetMargins(12, 20, 12);
$pdf->SetAutoPageBreak(true, 20);
$pdf->AddPage();
$pdf->SetFont('dejavusans', '', 12);

$pdf->SetFont('dejavusans', 'B', 18);
$pdf->Cell(0, 12, 'Popis gostiju', 0, 1, 'C');
$pdf->Ln(6);
$pdf->SetFont('dejavusans', '', 12);

$columnWidth = 88;
$leftX = 12;
$rightX = 12 + $columnWidth + 8;
$currentY = $pdf->GetY();

if ($mladenacki) {

    $yStart = $currentY;

    $pdf->SetXY($leftX, $yStart);
    $pdf->SetFont('dejavusans', 'B', 13);
    $pdf->Cell($columnWidth, 7, $mladenacki['name'], 0, 1);

    $pdf->SetFont('dejavusans', '', 11);

    $mlGuests = $byTable[$mladenacki['id']] ?? [];

    foreach ($mlGuests as $g) {
        $pdf->SetXY($leftX, $pdf->GetY());
        $pdf->Cell($columnWidth, 6, htmlspecialchars($g['name'], ENT_QUOTES, 'UTF-8'), 0, 1);
    }

    $currentY = $pdf->GetY() + 10;

    if ($currentY > 260) {
        $pdf->AddPage();
        $currentY = 20;
    }
}

for ($i = 0; $i < count($ostali); $i += 2) {

    $left = $ostali[$i];
    $leftGuests = $byTable[$left['id']] ?? [];

    $right = $ostali[$i + 1] ?? null;
    $rightGuests = $right ? ($byTable[$right['id']] ?? []) : [];

    $yStart = $currentY;

    $pdf->SetXY($leftX, $yStart);
    $pdf->SetFont('dejavusans', 'B', 13);
    $pdf->Cell($columnWidth, 7, $left['name'], 0, 1);

    $pdf->SetFont('dejavusans', '', 11);

    foreach ($leftGuests as $g) {
        $pdf->SetXY($leftX, $pdf->GetY());
        $pdf->Cell($columnWidth, 6, htmlspecialchars($g['name'], ENT_QUOTES, 'UTF-8'), 0, 1);
    }

    $leftHeight = $pdf->GetY() - $yStart;

    if ($right) {

        $pdf->SetXY($rightX, $yStart);
        $pdf->SetFont('dejavusans', 'B', 13);
        $pdf->Cell($columnWidth, 7, $right['name'], 0, 1);

        $pdf->SetFont('dejavusans', '', 11);

        foreach ($rightGuests as $g) {
            $pdf->SetXY($rightX, $pdf->GetY());
            $pdf->Cell($columnWidth, 6, htmlspecialchars($g['name'], ENT_QUOTES, 'UTF-8'), 0, 1);
        }

        $rightHeight = $pdf->GetY() - $yStart;
    } else {
        $rightHeight = 0;
    }

    $rowHeight = max($leftHeight, $rightHeight);
    $currentY = $yStart + $rowHeight + 10;

    if ($currentY > 260) {
        $pdf->AddPage();
        $currentY = 20;
    }
}

$pdf->Output('popis_gostiju.pdf', 'I');