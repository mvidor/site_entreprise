<h2>Fil des messages</h2>

<section id="search-section">
    <h3>Recherche en direct</h3>
    <input type="search" id="live-search-input" placeholder="Rechercher utilisateurs / publications / commentaires...">
    <div id="search-results"></div>
</section>

<section>
    <h3>Nouveau message</h3>

    <form method="post" action="index.php?controller=post&action=creer">
        <label for="titre">Titre :</label><br>
        <input type="text" name="titre" id="titre" required><br><br>

        <label for="contenu">Contenu :</label><br>
        <textarea name="contenu" id="contenu" rows="4" required></textarea><br><br>

        <button type="submit">Publier</button>
    </form>
</section>

<hr>

<section>
    <h3>Messages publiés</h3>

    <?php
    $commentsByPost = $commentsByPost ?? [];
    $reactionsByPost = $reactionsByPost ?? [];
    $userReactions = $userReactions ?? [];
    ?>

    <?php if (empty($posts)): ?>
        <p>Aucun message pour le moment.</p>
    <?php else: ?>
        <?php foreach ($posts as $post): ?>
            <?php
            $postComments = $commentsByPost[$post['id']] ?? [];
            $reactionCounts = $reactionsByPost[$post['id']] ?? [];
            $userReaction = $userReactions[$post['id']] ?? null;
            $likeCount = $reactionCounts['like'] ?? 0;
            ?>
            <article data-post-id="<?php echo $post['id']; ?>">
                <h4><?php echo htmlspecialchars($post['titre']); ?></h4>
                <p><?php echo nl2br(htmlspecialchars($post['contenu'])); ?></p>
                <p>
                    Publié par
                    <?php echo htmlspecialchars($post['auteur']); ?>
                    le <?php echo htmlspecialchars($post['date_publication']); ?>
                </p>

                <?php if ((int)$post['utilisateur_id'] === (int)$_SESSION['user_id']): ?>
                    <a href="index.php?controller=post&action=editForm&id=<?php echo $post['id']; ?>">Modifier</a>
                    |
                    <a href="index.php?controller=post&action=supprimer&id=<?php echo $post['id']; ?>"
                       onclick="return confirm('Supprimer ce message ?');">
                        Supprimer
                    </a>
                <?php endif; ?>

                <div class="reactions">
                    <button
                        type="button"
                        class="reaction-btn<?php echo $userReaction === 'like' ? ' active' : ''; ?>"
                        data-post-id="<?php echo $post['id']; ?>"
                        data-type="like">
                        👍 J'aime <span class="reaction-count"><?php echo $likeCount; ?></span>
                    </button>
                </div>

                <div class="comments" data-post-id="<?php echo $post['id']; ?>">
                    <h5>Commentaires</h5>
                    <div class="comment-list">
                        <?php if (empty($postComments)): ?>
                            <p class="no-comment">Aucun commentaire pour le moment.</p>
                        <?php else: ?>
                            <?php foreach ($postComments as $comment): ?>
                                <?php
                                $up = (int)($comment['upvotes'] ?? 0);
                                $down = (int)($comment['downvotes'] ?? 0);
                                $currentVote = (int)($comment['current_user_vote'] ?? 0);
                                $isAuthor = (int)$comment['utilisateur_id'] === (int)$_SESSION['user_id'];
                                ?>
                                <div class="comment" data-comment-id="<?php echo $comment['id']; ?>" data-user-vote="<?php echo $currentVote; ?>">
                                    <strong><?php echo htmlspecialchars($comment['auteur']); ?></strong>
                                    <small><?php echo htmlspecialchars($comment['date_creation']); ?></small>
                                    <p
                                        class="comment-content<?php echo $isAuthor ? ' editable' : ''; ?>"
                                        <?php echo $isAuthor ? 'contenteditable="true"' : ''; ?>
                                        data-comment-id="<?php echo $comment['id']; ?>"
                                    ><?php echo nl2br(htmlspecialchars($comment['contenu'])); ?></p>
                                    <?php if ($isAuthor): ?>
                                        <small class="edit-hint">Cliquez pour éditer puis sortez du champ pour enregistrer.</small>
                                    <?php endif; ?>
                                    <div class="comment-votes">
                                        <button type="button" class="vote-btn up<?php echo $currentVote === 1 ? ' active' : ''; ?>"
                                                data-comment-id="<?php echo $comment['id']; ?>" data-value="1">
                                            ▲ <span class="up-count"><?php echo $up; ?></span>
                                        </button>
                                        <button type="button" class="vote-btn down<?php echo $currentVote === -1 ? ' active' : ''; ?>"
                                                data-comment-id="<?php echo $comment['id']; ?>" data-value="-1">
                                            ▼ <span class="down-count"><?php echo $down; ?></span>
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <form class="comment-form" data-post-id="<?php echo $post['id']; ?>">
                        <label for="comment-<?php echo $post['id']; ?>">Ajouter un commentaire :</label><br>
                        <textarea id="comment-<?php echo $post['id']; ?>" name="contenu" rows="2" required></textarea><br>
                        <button type="submit">Commenter</button>
                        <span class="comment-error" hidden></span>
                    </form>
                </div>
            </article>
            <hr>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

<script>
(function () {
    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    // Ajout de commentaire (Ajax)
    document.querySelectorAll('.comment-form').forEach(function (form) {
        form.addEventListener('submit', async function (event) {
            event.preventDefault();

            const postId = form.dataset.postId;
            const textarea = form.querySelector('textarea');
            const contenu = textarea.value.trim();
            const errorEl = form.querySelector('.comment-error');
            const listEl = form.parentElement.querySelector('.comment-list');

            if (!contenu) {
                errorEl.textContent = 'Commentaire vide';
                errorEl.hidden = false;
                return;
            }

            errorEl.hidden = true;

            try {
                const response = await fetch('index.php?controller=comment&action=ajouter', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: new URLSearchParams({ post_id: postId, contenu: contenu }).toString(),
                });

                const data = await response.json();

                if (!response.ok || !data.success) {
                    throw new Error(data.message || "Impossible d'ajouter le commentaire");
                }

                const emptyMsg = listEl.querySelector('.no-comment');
                if (emptyMsg) emptyMsg.remove();

                const div = document.createElement('div');
                div.className = 'comment';
                div.dataset.commentId = data.comment.id;
                div.dataset.userVote = '0';
                div.innerHTML =
                    '<strong>' + escapeHtml(data.comment.auteur) + '</strong> ' +
                    '<small>' + escapeHtml(data.comment.date_creation) + '</small>' +
                    '<p class="comment-content editable" contenteditable="true" data-comment-id="' + data.comment.id + '">' +
                    escapeHtml(data.comment.contenu) + '</p>' +
                    '<small class="edit-hint">Cliquez pour éditer puis sortez du champ pour enregistrer.</small>' +
                    '<div class="comment-votes">' +
                    '<button type="button" class="vote-btn up" data-comment-id="' + data.comment.id + '" data-value="1">▲ <span class="up-count">0</span></button>' +
                    '<button type="button" class="vote-btn down" data-comment-id="' + data.comment.id + '" data-value="-1">▼ <span class="down-count">0</span></button>' +
                    '</div>';

                listEl.appendChild(div);
                attachInlineEdit(div.querySelectorAll('.comment-content.editable'));
                attachVoteButtons(div.querySelectorAll('.vote-btn'));
                textarea.value = '';
            } catch (error) {
                errorEl.textContent = error.message;
                errorEl.hidden = false;
            }
        });
    });

    // Réactions (like)
    document.querySelectorAll('.reaction-btn').forEach(function (btn) {
        btn.addEventListener('click', async function () {
            const postId = btn.dataset.postId;
            const type = btn.dataset.type;
            const countEl = btn.querySelector('.reaction-count');

            try {
                const response = await fetch('index.php?controller=reaction&action=toggle', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: new URLSearchParams({ post_id: postId, type: type }).toString(),
                });
                const data = await response.json();
                if (!response.ok || !data.success) {
                    throw new Error(data.message || 'Erreur réaction');
                }
                const newCount = data.counts[type] || 0;
                countEl.textContent = newCount;
                if (data.user_reaction === type) {
                    btn.classList.add('active');
                } else {
                    btn.classList.remove('active');
                }
            } catch (error) {
                alert(error.message);
            }
        });
    });

    // Votes sur commentaires
    function handleVoteClick(event) {
        const btn = event.currentTarget;
        const commentId = btn.dataset.commentId;
        const value = btn.dataset.value;
        const commentEl = btn.closest('.comment');
        const upEl = commentEl.querySelector('.up-count');
        const downEl = commentEl.querySelector('.down-count');
        const upBtn = commentEl.querySelector('.vote-btn.up');
        const downBtn = commentEl.querySelector('.vote-btn.down');

        fetch('index.php?controller=vote&action=commenter', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({ comment_id: commentId, value: value }).toString(),
        })
            .then((response) => response.json().then((data) => ({ data, ok: response.ok })))
            .then(({ data, ok }) => {
                if (!ok || !data.success) {
                    throw new Error(data.message || 'Vote impossible');
                }
                upEl.textContent = data.upvotes;
                downEl.textContent = data.downvotes;
                commentEl.dataset.userVote = data.user_vote;
                upBtn.classList.toggle('active', data.user_vote === 1);
                downBtn.classList.toggle('active', data.user_vote === -1);
            })
            .catch((err) => alert(err.message));
    }

    function attachVoteButtons(buttons) {
        buttons.forEach(function (btn) {
            btn.removeEventListener('click', handleVoteClick);
            btn.addEventListener('click', handleVoteClick);
        });
    }
    attachVoteButtons(document.querySelectorAll('.vote-btn'));

    // Edition inline des commentaires (blur = sauvegarde)
    function attachInlineEdit(nodes) {
        nodes.forEach(function (p) {
            p.addEventListener('blur', async function () {
                const id = p.dataset.commentId;
                const contenu = p.innerText.trim();
                if (!contenu) {
                    alert('Contenu vide');
                    return;
                }

                try {
                    const response = await fetch('index.php?controller=comment&action=modifier', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: new URLSearchParams({ id: id, contenu: contenu }).toString(),
                    });
                    const data = await response.json();
                    if (!response.ok || !data.success) {
                        throw new Error(data.message || 'Edition impossible');
                    }
                    p.innerHTML = escapeHtml(data.comment.contenu);
                } catch (error) {
                    alert(error.message);
                }
            });
        });
    }
    attachInlineEdit(document.querySelectorAll('.comment-content.editable'));

    // Recherche en direct (debounce)
    (function () {
        const input = document.getElementById('live-search-input');
        const results = document.getElementById('search-results');
        if (!input) return;

        let timer = null;

        function renderResults(data) {
            const parts = [];
            if (data.users?.length) {
                parts.push('<div><strong>Utilisateurs</strong><ul>' +
                    data.users.map(u => '<li>' + escapeHtml(u.nom) + '</li>').join('') +
                    '</ul></div>');
            }
            if (data.posts?.length) {
                parts.push('<div><strong>Publications</strong><ul>' +
                    data.posts.map(p => '<li>' + escapeHtml(p.titre || '') + '</li>').join('') +
                    '</ul></div>');
            }
            if (data.comments?.length) {
                parts.push('<div><strong>Commentaires</strong><ul>' +
                    data.comments.map(c => '<li>' + escapeHtml(c.contenu || '') + '</li>').join('') +
                    '</ul></div>');
            }
            results.innerHTML = parts.join('') || '<em>Aucun résultat</em>';
        }

        input.addEventListener('input', function () {
            const q = input.value.trim();
            if (timer) window.clearTimeout(timer);
            timer = window.setTimeout(async function () {
                if (!q) {
                    results.innerHTML = '';
                    return;
                }
                try {
                    const response = await fetch('index.php?controller=search&action=live&q=' + encodeURIComponent(q));
                    const data = await response.json();
                    renderResults(data);
                } catch (error) {
                    results.innerHTML = '<em>Erreur de recherche</em>';
                }
            }, 300);
        });
    })();

    // Notifications (poll toutes les 10s)
    (function () {
        const badge = document.getElementById('notif-count');
        const markBtn = document.getElementById('notif-mark-read');
        if (!badge || !markBtn) return;

        async function poll() {
            try {
                const response = await fetch('index.php?controller=notification&action=poll');
                const data = await response.json();
                if (!response.ok || !data.success) {
                    throw new Error();
                }
                badge.textContent = data.unread_count;
            } catch (e) {
                // silencieux
            }
        }

        markBtn.addEventListener('click', async function () {
            try {
                await fetch('index.php?controller=notification&action=markAllRead', { method: 'POST' });
                badge.textContent = '0';
            } catch (e) {
                alert('Impossible de marquer comme lues');
            }
        });

        poll();
        setInterval(poll, 10000);
    })();
})();
</script>
