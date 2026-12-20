<?php

namespace App\Console\Commands;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * 管理者を作る。会員登録の画面は設けず、サーバーを操作できる人だけがこのコマンドで追加する。
 * 登録済みのメールアドレスなら、確認のうえパスワードを変更する。
 * パスワードは画面から入力する。引数にすると、コマンドの履歴に残るため受け付けない。
 */
class CreateAdmin extends Command
{
    private const MIN_PASSWORD_LENGTH = 12;

    protected $signature = 'mikke:create-admin {--name=Admin : Display name}';

    protected $description = 'Create an administrator, or change the password of an existing one';

    public function handle(): int
    {
        $email = Str::lower(trim((string) $this->ask('Email')));

        if (Validator::make(['email' => $email], ['email' => ['required', 'email', 'max:255']])->fails()) {
            $this->error('The email address is not valid.');

            return self::FAILURE;
        }

        $user = User::where('email', $email)->first();

        if ($user && ! $this->confirm('This administrator already exists. Change the password?')) {
            $this->info('Nothing was changed.');

            return self::SUCCESS;
        }

        $password = (string) $this->secret('Password (at least '.self::MIN_PASSWORD_LENGTH.' characters, not shown while typing)');

        // bcrypt は72バイトより後ろを無視する。
        if (Str::length($password) < self::MIN_PASSWORD_LENGTH || strlen($password) > 72) {
            $this->error('The password must be '.self::MIN_PASSWORD_LENGTH.' to 72 characters.');

            return self::FAILURE;
        }

        if ($password !== (string) $this->secret('Password again')) {
            $this->error('The passwords do not match.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($user, $email, $password): void {
            if ($user) {
                $user->update(['password_hash' => $password, 'is_active' => true]);
                // 変更前のパスワードで入っている端末をログアウトさせる。
                DB::table('sessions')->where('user_id', $user->id)->delete();
            } else {
                $user = User::create(['name' => $this->option('name'), 'email' => $email, 'password_hash' => $password]);
            }

            if (! $user->organizations()->exists()) {
                // 初期は1組織で運用する。
                $organization = Organization::orderBy('id')->first() ?? Organization::create(['name' => 'MIKKE']);
                $user->organizations()->attach($organization->id, ['role' => Organization::ROLE_OWNER]);
            }
        });

        $this->info($user ? 'The password was changed.' : 'The administrator was created.');

        return self::SUCCESS;
    }
}
