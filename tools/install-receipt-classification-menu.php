<?php
$p=dirname(__DIR__).'/resources/views/accounts/sidebar.blade.php';
if(!is_file($p)){fwrite(STDERR,"Sidebar not found. See INSTALL.md.\n");exit(1);}
$s=file_get_contents($p);
if(str_contains($s,"'accounts.cash-documents.classifications'")){echo "Menu already installed.\n";exit;}
$anchor="['Other Income & Funding Receipts'";
$pos=strpos($s,$anchor);
if($pos===false){fwrite(STDERR,"Menu anchor not found. Add menu item manually; see INSTALL.md.\n");exit(1);}
$end=strpos($s,"\n",$pos);
if($end===false){fwrite(STDERR,"Invalid sidebar anchor.\n");exit(1);}
$line="            ['Receipt Classifications','accounts.cash-documents.classifications',[],'accounts.ledger.view'],\n";
$s=substr_replace($s,$line,$end+1,0);
if(file_put_contents($p,$s)===false){fwrite(STDERR,"Unable to write sidebar.\n");exit(1);}
echo "Receipt Classification menu ready.\n";
