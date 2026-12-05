<?php
/** @var array<string, list<array<string, mixed>>> $topicRoadmap */
$topicCount = array_sum(array_map('count', $topicRoadmap));
?>
<section class="topic-roadmap" aria-label="Course topic roadmaps">
    <?php if ($topicRoadmap === []): ?>
        <div class="card radius-15 topic-roadmap-empty">
            <h2>No course roadmaps found</h2>
            <p><?= $filters['q'] !== '' || $filters['status'] !== '' || $filters['records'] !== ''
                ? 'Try changing the filters, or add a topic to a course.'
                : 'Add topics and link each one to a course to build its day-by-day roadmap.' ?></p>
            <a class="btn btn-primary" href="<?= esc(site_url($path) . '?mode=add', 'attr') ?>">Add topic</a>
        </div>
    <?php else: ?>
        <div class="topic-roadmap-summary">
            <div><strong><?= count($topicRoadmap) ?></strong><span>Courses</span></div>
            <div><strong><?= $topicCount ?></strong><span>Topics in this view</span></div>
            <p>Open a course to follow its topics in day-by-day order.</p>
        </div>
        <div class="topic-course-list">
            <?php foreach ($topicRoadmap as $courseName => $topics): ?>
                <details class="topic-course-card">
                    <summary>
                        <span class="topic-course-icon" aria-hidden="true">▤</span>
                        <span class="topic-course-title"><strong><?= esc($courseName) ?></strong><small><?= count($topics) ?> <?= count($topics) === 1 ? 'topic' : 'topics' ?> · roadmap</small></span>
                        <span class="topic-course-open">View roadmap <span aria-hidden="true">⌄</span></span>
                    </summary>
                    <ol class="topic-roadmap-timeline">
                        <?php foreach ($topics as $topic): ?>
                            <li class="topic-roadmap-item">
                                <div class="topic-roadmap-day"><span>DAY</span><strong><?= (int) $topic['roadmap_day'] ?></strong></div>
                                <div class="topic-roadmap-content">
                                    <div class="topic-roadmap-title-row">
                                        <div><h3><?= esc($topic['title']) ?></h3>
                                            <?php if (! empty($topic['field_subject'])): ?><span class="topic-roadmap-subject"><?= esc($topic['field_subject']) ?></span><?php endif ?>
                                        </div>
                                        <div class="topic-roadmap-actions">
                                            <?= view('mlm/shared/action_icon', ['kind' => 'details', 'url' => site_url($path) . '?view=' . (int) $topic['id']]) ?>
                                            <?= view('mlm/shared/action_icon', ['kind' => 'edit', 'url' => site_url($path) . '?edit=' . (int) $topic['id']]) ?>
                                            <form method="post" action="<?= esc(site_url($path), 'attr') ?>">
                                                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $topic['id'] ?>">
                                                <?= view('mlm/shared/action_icon', ['kind' => 'archive']) ?>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </li>
                        <?php endforeach ?>
                    </ol>
                </details>
            <?php endforeach ?>
        </div>
    <?php endif ?>
</section>
