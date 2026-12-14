<?php
namespace App\Security;
final class PasswordStrength {public function score(string $p): int {if(mb_strlen($p)<8){return 0;}$s=1;if(mb_strlen($p)>=12){$s++;}if(preg_match('/[A-Z]/',$p) && preg_match('/[a-z]/',$p)){$s++;}if(preg_match('/\d/',$p) && preg_match('/[^a-zA-Z0-9]/',$p)){$s++;}return $s;}}
