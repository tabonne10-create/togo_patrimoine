<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\ServiceUser;

/**
 * documents.view : comptable, gestionnaire, auditeur, admin (+ décideur ? non)
 * documents.manage : gestionnaire, admin
 *
 * Le responsable régional ne voit que les documents des biens
 * de sa région (via la région du bien dans le patrimoine-service).
 */
class DocumentPolicy
{
    public function viewAny(ServiceUser $user): bool
    {
        return $user->hasPermission('documents.view');
    }

    public function view(ServiceUser $user, Document $document): bool
    {
        if (! $this->viewAny($user)) {
            return false;
        }

        if ($user->hasRole('responsable_regional') && $user->region) {
            return $document->region === null || $document->region === $user->region;
        }

        return true;
    }

    public function create(ServiceUser $user): bool
    {
        return $user->hasPermission('documents.manage');
    }

    public function update(ServiceUser $user, Document $document): bool
    {
        return $user->hasPermission('documents.manage');
    }

    public function delete(ServiceUser $user, Document $document): bool
    {
        return $user->hasPermission('documents.manage');
    }

    public function download(ServiceUser $user, Document $document): bool
    {
        return $this->view($user, $document);
    }
}
