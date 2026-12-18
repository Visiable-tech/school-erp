<?php
// Update only the two relevant items, preserving newer sidebar edits.
$p=dirname(__DIR__).'/resources/views/accounts/sidebar.blade.php';
if(!is_file($p)){fwrite(STDERR,"Sidebar not found; see INSTALL.md.\n");exit(1);}
$s=file_get_contents($p);
$items=[
 'accounts.cash-documents.receipts'=>["['Expense Register'", "            ['Other Income & Funding Receipts','accounts.cash-documents.receipts',[],'accounts.ledger.view'],\n"],
 'accounts.cash-documents.opening'=>["['Chart of Accounts & Journal Entries'", "            ['Opening Balances','accounts.cash-documents.opening',[],'accounts.ledger.view'],\n"],
];
foreach($items as $route=>[$anchor,$line]){
 if(str_contains($s,$route))continue;
 $pos=strpos($s,$anchor);
 if($pos===false){fwrite(STDERR,"Cannot find menu anchor for $route; no changes written. Add menu item manually.\n");exit(1);}
 $lineStart=strrpos(substr($s,0,$pos),"\n");$lineStart=$lineStart===false?0:$lineStart+1;
 $s=substr_replace($s,$line,$lineStart,0);
}
if(file_get_contents($p)!==$s && file_put_contents($p,$s)===false){fwrite(STDERR,"Unable to write sidebar.\n");exit(1);}
echo "Cash document menu ready.\n";
