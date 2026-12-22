// Quita de la base local la cuenta de administración de demostración que creó admin-demo.php (y su perfil, que se borra de verdad y no solo se oculta).
$u = App\Models\User::withoutGlobalScopes()->where('email', 'qa-admin@horizontia.test')->first();
if ($u) { $u->syncRoles([]); DB::table('profiles')->where('user_id', $u->id)->delete(); $u->forceDelete(); }
echo $u ? "admin de demostración {$u->id} quitado" : 'no había';
