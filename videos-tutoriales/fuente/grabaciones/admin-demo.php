// SOLO en la base local: una cuenta de administración de demostración para grabar la aprobación (la misma que crea TestingSeeder).
if (!app()->environment('local', 'development') || config('database.connections.mysql.host') !== 'mysql') { echo 'solo en local'; return; }
$u = App\Models\User::firstOrCreate(['email' => 'qa-admin@horizontia.test'], ['password' => Hash::make('Password123!'), 'email_verified_at' => now()]);
if (!$u->hasRole('admin')) $u->assignRole('admin'); $u->profile()->firstOrCreate(['user_id' => $u->id], ['first_name' => 'Administración', 'last_name' => 'Horizontia', 'verified_at' => now()]); echo "admin {$u->id}";
