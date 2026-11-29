<?php
declare(strict_types=1);
const ADMIN_PAGE_PERMISSIONS=[
'dashboard.php'=>['view_dashboard'],'voter-management.php'=>['manage_voters'],
'candidate-management.php'=>['manage_candidates'],'election-management.php'=>['manage_elections'],
'officer-management.php'=>['manage_officers'],'election-approvals.php'=>['approve_open','approve_close','approve_release'],
'ballot-printing.php'=>['print_ballots','approve_print_replacement'],'vote-monitoring.php'=>['view_monitor'],
'results.php'=>['view_results'],'reports.php'=>['view_reports'],'security-logs.php'=>['manage_security'],
'branding.php'=>['manage_settings'],'themes.php'=>[]];
function admin_allowed_pages(array $u):array {
 if(($u['status']??'')!=='active'||($u['role_slug']??'')!=='admin')return [];
 $permissions=officer_permissions($u);$pages=[];
 foreach(ADMIN_PAGE_PERMISSIONS as $page=>$needs)if(!$needs||array_intersect($needs,$permissions))$pages[]='admin/'.$page;
 return $pages;
}
function admin_page_allowed(array $u,string $path):bool {
 $path=preg_replace('/\.html$/D','.php',parse_url($path,PHP_URL_PATH)??'');
 return in_array('admin/'.basename($path),admin_allowed_pages($u),true);
}
function officer_require_any(array $permissions):array {
 $u=require_admin();foreach($permissions as $permission)if(officer_can($u,$permission))return $u;
 throw new GovernanceError('Your assigned responsibilities do not allow this action.',403);
}
