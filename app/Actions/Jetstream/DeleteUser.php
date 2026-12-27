<?php

namespace App\Actions\Jetstream;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Laravel\Jetstream\Contracts\DeletesUsers;

class DeleteUser implements DeletesUsers
{
    public function __construct(private NotificationService $notifications) {}

    /**
     * Delete the given user.
     */
    public function delete(User $user): void
    {
        $photoPath = $user->profile_photo_path;

        $notified = DB::transaction(function () use ($user) {
            $partnerId = $this->lockCouple($user);

            $this->handOverCategoriesInUse($user, $partnerId);

            // Antes das transações e metas, que identificam os avisos antigos
            $notified = $this->notifications->deleteCausedBy($user, $partnerId);

            // As transações saem antes das categorias: a chave de category_id é restrict
            Transaction::where('created_by', $user->id)->delete();
            Category::where('user_id', $user->id)->delete();

            User::where('partner_id', $user->id)->update(['partner_id' => null]);

            $this->deleteCredentials($user);

            // Metas, avisos recebidos, comentários e auditoria saem em cascata
            $user->delete();

            return $notified;
        });

        foreach ($notified as $userId) {
            $this->notifications->invalidateUnreadCountCache($userId);
        }

        // Arquivo só sai depois que o banco confirmou a exclusão
        if ($photoPath) {
            Storage::disk($this->profilePhotoDisk())->delete($photoPath);
        }
    }

    /**
     * Mesma regra do HasProfilePhoto, onde o método é protegido.
     */
    private function profilePhotoDisk(): string
    {
        return isset($_ENV['VAPOR_ARTIFACT_NAME']) ? 's3' : config('jetstream.profile_photo_disk', 'public');
    }

    /**
     * Bloqueia o usuário e o parceiro em ordem de id (mesma ordem do vínculo de parceiro).
     */
    private function lockCouple(User $user): ?int
    {
        $ids = array_filter([$user->id, User::whereKey($user->id)->value('partner_id')]);

        return User::whereKey($ids)->orderBy('id')->lockForUpdate()->get()->find($user->id)?->partner_id;
    }

    /**
     * Categoria própria usada em transação de outra pessoa passa para ela,
     * sem virar global: a transação continua com a mesma categoria.
     * Havendo mais de uma pessoa, o parceiro atual tem preferência.
     */
    private function handOverCategoriesInUse(User $user, ?int $partnerId): void
    {
        $categoryIds = Category::where('user_id', $user->id)->lockForUpdate()->pluck('id');

        $owners = Transaction::whereIn('category_id', $categoryIds)
            ->where('created_by', '!=', $user->id)
            ->orderBy('created_by')
            ->get(['category_id', 'created_by'])
            ->groupBy('category_id')
            ->map(function ($transactions) use ($partnerId) {
                $creators = $transactions->pluck('created_by')->map(fn ($id) => (int) $id);

                return $creators->contains($partnerId) ? $partnerId : $creators->first();
            });

        foreach ($owners->keys()->groupBy(fn ($categoryId) => $owners[$categoryId]) as $ownerId => $ids) {
            Category::whereKey($ids->all())->update(['user_id' => $ownerId]);

            Log::info('Exclusão de conta: categorias em uso transferidas para quem as utiliza.', [
                'deleted_user_id' => $user->id,
                'new_owner_id' => $ownerId,
                'category_ids' => $ids->sort()->values()->all(),
            ]);
        }
    }

    /**
     * Tokens, sessões e pedidos de senha não têm chave estrangeira para users.
     */
    private function deleteCredentials(User $user): void
    {
        $user->tokens()->delete();

        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))
                ->table(config('session.table'))
                ->where('user_id', $user->id)
                ->delete();
        }

        DB::table(config('auth.passwords.users.table'))->where('email', $user->email)->delete();
    }
}
