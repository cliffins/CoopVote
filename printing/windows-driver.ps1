# Printer-independent Windows driver prototype. Requires real Windows/hardware acceptance.
param([ValidateSet('Inspect','Print')][string]$Action,[Parameter(Mandatory=$true)][string]$PrinterName)
$ErrorActionPreference='Stop'
$printer=Get-Printer -Name $PrinterName
$port=Get-PrinterPort -Name $printer.PortName
if($printer.Name -match '(?i)pdf|xps|onenote|fax|file|virtual|document.writer') { throw 'Virtual printers are prohibited.' }
# Generic Windows TCP/WSD ports do not prove encrypted transport. Fail closed.
if($port.Name -notmatch '^USB\d+$') { throw 'This prototype requires an inventoried USB port; encrypted network drivers need an accepted adapter.' }
$uri='usb://windows/'+$port.Name
if($Action -eq 'Inspect') { @{uri=$uri;driver=$printer.DriverName} | ConvertTo-Json -Compress; exit 0 }
Add-Type -AssemblyName System.Drawing
$paper=[Console]::In.ReadToEnd()
if($paper.Length -gt 20000 -or $paper -match '[\x00-\x08\x0B\x0C\x0E-\x1F]') { throw 'Invalid ballot text.' }
$document=New-Object System.Drawing.Printing.PrintDocument
$document.PrinterSettings.PrinterName=$PrinterName
$document.PrinterSettings.Copies=1
$document.PrinterSettings.PrintToFile=$false
$document.DocumentName='Anonymous ballot'
$document.PrintController=New-Object System.Drawing.Printing.StandardPrintController
$font=New-Object System.Drawing.Font('Arial',11)
$script:remaining=$paper
$document.add_PrintPage({param($sender,$e)
    [int]$chars=0;[int]$lines=0
    $size=New-Object System.Drawing.SizeF($e.MarginBounds.Width,$e.MarginBounds.Height)
    $format=[System.Drawing.StringFormat]::GenericTypographic
    $e.Graphics.MeasureString($script:remaining,$font,$size,$format,[ref]$chars,[ref]$lines) | Out-Null
    if($chars -le 0){throw 'Ballot cannot fit on the configured paper.'}
    $rect=New-Object System.Drawing.RectangleF($e.MarginBounds.X,$e.MarginBounds.Y,$e.MarginBounds.Width,$e.MarginBounds.Height)
    $e.Graphics.DrawString($script:remaining.Substring(0,$chars),$font,[System.Drawing.Brushes]::Black,$rect,$format)
    $script:remaining=$script:remaining.Substring($chars)
    $e.HasMorePages=$script:remaining.Length -gt 0
})
try { $document.Print() } finally { $document.Dispose();$font.Dispose();$script:remaining='';$paper='' }
# Spool success deliberately does not assert that paper physically emerged.
@{status='OUTCOME_UNCERTAIN'} | ConvertTo-Json -Compress
