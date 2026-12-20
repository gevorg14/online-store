<?php
namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateAdmin extends Command
{
    protected $signature = 'shop:admin {email}';
    protected $description = 'Create a shop administrator';
    public function handle(): int
    {
        $email=mb_strtolower(trim($this->argument('email')));
        if (User::where('email',$email)->exists()) { $this->error('This email is already registered.'); return self::FAILURE; }
        $password=config('shop.admin_password') ?: $this->secret('Password (10–64 characters)');
        $validation=Validator::make(['email'=>$email,'password'=>$password],['email'=>'required|email|max:160','password'=>'required|string|min:10|max:64']);
        if ($validation->fails() || strlen((string) $password)>72) { $this->error('Check the email and password length.'); return self::FAILURE; }
        $user=new User(['name'=>'Store admin','email'=>$email,'password'=>$password]);
        $user->is_admin=true; $user->save(); $this->info('Admin created.'); return self::SUCCESS;
    }
}
