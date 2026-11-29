# Fail closed unless the local account, Administrators and SYSTEM are the only allowed principals.
param([Parameter(Mandatory=$true)][string]$Path)
$ErrorActionPreference='Stop'
$allowed=@([System.Security.Principal.WindowsIdentity]::GetCurrent().User.Value,'S-1-5-18','S-1-5-32-544')
$acl=Get-Acl -LiteralPath $Path
foreach($rule in $acl.Access){
 $sid=$rule.IdentityReference.Translate([System.Security.Principal.SecurityIdentifier]).Value
 if($rule.AccessControlType -eq 'Allow' -and $sid -notin $allowed){throw 'Restrict agent configuration and ledger ACLs to the service account, SYSTEM and Administrators.'}
}
