<div class="dashboard-grid full-width">
    <?php if ($isOwner): ?>
        <section class="panel card radius-15 p-4" id="company-logins" style="scroll-margin-top: 145px">
            <h2 class="mb-3">Company logins</h2>
            <div class="table-responsive"><table class="directory">
                <thead><tr><th scope="col">Email</th><th scope="col">Role</th><th scope="col">Access</th><th scope="col">Action</th></tr></thead>
                <tbody><?php foreach ($companyLogins as $login): ?>
                    <tr><td><?= esc($login['email']) ?></td>
                        <td><?= $login['is_demo'] ? 'Demo' : ($login['member_id'] === null ? 'Company admin' : 'Member') ?></td>
                        <td><?= $login['disabled'] ? 'Revoked' : 'Active' ?></td>
                        <td><form method="post" action="<?= esc(site_url('mlm/companies/' . $record['id'] . '/accounts/' . $login['id']), 'attr') ?>">
                            <?= csrf_field() ?>
                            <?php if ($login['disabled']): ?>
                                <label>New password<input name="password" type="password" minlength="12" maxlength="72" required autocomplete="new-password"></label>
                                <button class="btn btn-sm btn-primary" name="action" value="restore">Restore access</button>
                            <?php else: ?>
                                <button class="btn btn-sm btn-outline-danger" name="action" value="revoke">Revoke access</button>
                            <?php endif ?>
                        </form></td></tr>
                <?php endforeach ?></tbody>
            </table></div>
        </section>
    <?php endif ?>
    <section class="panel card radius-15 p-4">
        <h2 class="mb-3"><?= $isOwner ? 'Company information' : 'Member information' ?></h2>
        <dl>
            <dt><?= $isOwner ? 'Admin email' : 'Email' ?></dt>
            <dd><?= esc($record['email']) ?></dd>
            <?php if ($isOwner): ?>
                <dt>Total members</dt>
                <dd><?= (int) $record['member_count'] ?></dd>
            <?php else: ?>
                <dt>Sponsor</dt>
                <dd><?= esc($record['sponsor_name'] ?? 'No sponsor') ?></dd>
                <dt>People invited directly</dt>
                <dd><?= count($invited) ?></dd>
            <?php endif ?>
        </dl>
        <?php if (! $isOwner && $invited !== []): ?>
            <ul class="mb-0">
                <?php foreach ($invited as $member): ?>
                    <li><a href="<?= esc(site_url('mlm/members/' . $member['id']), 'attr') ?>"><?= esc($member['name']) ?></a></li>
                <?php endforeach ?>
            </ul>
        <?php endif ?>
    </section>
    <section class="panel card radius-15 p-4">
        <h2 class="mb-3"><?= $isOwner ? 'Edit company name' : 'Edit member name' ?></h2>
        <form method="post" action="<?= esc(site_url(($isOwner ? 'mlm/companies/' : 'mlm/members/') . $record['id']), 'attr') ?>">
            <?= csrf_field() ?>
            <label>Name<input name="name" maxlength="120" required value="<?= esc($record['name'], 'attr') ?>"></label>
            <button type="submit" class="btn btn-primary">Save name</button>
        </form>
    </section>
    <section class="panel card radius-15 p-4">
        <?php if ($isOwner): ?>
            <h2 class="mb-2">Reset admin password</h2>
            <p class="muted">The admin will need to sign in again with the new password.</p>
            <form method="post" action="<?= esc(site_url('mlm/companies/' . $record['id'] . '/password'), 'attr') ?>">
                <?= csrf_field() ?>
                <label>New password
                    <input type="password" name="password" minlength="12" maxlength="72" required autocomplete="new-password">
                    <small>Use at least 12 characters.</small>
                </label>
                <button class="btn btn-primary" type="submit">Save password</button>
            </form>
        <?php else: ?>
            <h2 class="mb-2">Sponsor chain</h2>
            <p class="muted">Start with this member’s sponsor and follow who invited them.</p>
            <?php if ($sponsors === []): ?>
                <p class="mb-0">This member has no sponsor.</p>
            <?php else: ?>
                <ol class="mb-0">
                    <?php foreach ($sponsors as $sponsor): ?>
                        <li><a href="<?= esc(site_url('mlm/members/' . $sponsor['id']), 'attr') ?>"><?= esc($sponsor['name']) ?></a></li>
                    <?php endforeach ?>
                </ol>
            <?php endif ?>
        <?php endif ?>
    </section>
</div>
