<?php
// Hinglish controller guide: public website pages, gallery uploads, publishing aur website feed manage karta hai.

namespace App\Controllers\Website;

use App\Controllers\Mlm\Mlm;


use CodeIgniter\Exceptions\PageNotFoundException;

class ManagedWebsites extends Mlm
{
    public const LAYOUTS = ['standard' => 'Text page', 'feature' => 'Image and text', 'gallery' => 'Photo gallery'];
    public const BUILT_INS = ['home' => 'Home / Index', 'about' => 'About', 'courses' => 'Courses', 'faculty' => 'Faculty', 'gallery' => 'Gallery'];
    public const HOME_SECTIONS = [
        'hero' => 'Hero', 'marquee' => 'Updates strip', 'about' => 'About', 'courses' => 'Courses',
        'results' => 'Results', 'faculty' => 'Faculty', 'resources' => 'Resources',
        'testimonials' => 'Testimonials', 'contact' => 'Contact',
    ];

    public function manage()
    {
        $account = $this->adminAccount();
        if ($account === null) {
            return $this->index();
        }
        $company = db_connect()->table('companies')->select('name, brand_name, brand_text_color, brand_marquee, brand_name_position, logo_type')
            ->where('id', $account['company_id'])->get()->getRowArray();
        $sites = $this->sites($account)->orderBy('name')->get()->getResultArray();
        $siteId = $this->request->getGet('site') ?? ($sites[0]['id'] ?? null);
        $site = $siteId === null ? null : $this->findSite($account, (string) $siteId);
        $pages = $site === null ? [] : $this->pages($site)->orderBy('title')->get()->getResultArray();
        $slug = $this->request->getGet('page');
        $selected = is_string($slug) ? (array_column($pages, null, 'slug')[$slug] ?? null) : null;
        if ($selected === null && is_string($slug) && isset(self::BUILT_INS[$slug])) {
            $selected = ['slug' => $slug, 'title' => self::BUILT_INS[$slug], 'show_in_menu' => 1,
                'layout' => $slug === 'gallery' ? 'gallery' : 'standard'];
        }
        $canAddWebsite = $this->canDelegated($account, 'Website', 'websites', 'add');
        $canEditWebsite = $this->canDelegated($account, 'Website', 'websites', 'edit');
        $canAddPage = $canAddWebsite;
        $canEditPage = $canEditWebsite;
        return view('mlm/website/managed_websites', compact('account', 'company', 'sites', 'site', 'pages', 'selected', 'canAddWebsite', 'canEditWebsite', 'canAddPage', 'canEditPage'));
    }

    public function saveSite()
    {
        $account = $this->adminAccount();
        if ($account === null) {
            return $this->index()->withCookies();
        }
        $submittedId = $this->field('site_id');
        $permission = $submittedId === '' ? 'add' : 'edit';
        if (! $this->canDelegated($account, 'Website', 'websites', $permission)) {
            throw PageNotFoundException::forPageNotFound();
        }
        $name = $this->field('name');
        $url = rtrim($this->field('base_url'), '/');
        $back = redirect()->to(site_url('mlm/websites'))->withCookies();
        if ($name === '' || mb_strlen($name) > 120 || ! $this->webUrl($url)
            || parse_url($url, PHP_URL_QUERY) !== null || parse_url($url, PHP_URL_FRAGMENT) !== null) {
            return $back->with('mlm_error', 'Enter a site name and a valid website base URL.');
        }
        $existing = $this->sites($account)->where('base_url', $url)->get()->getRowArray();
        if ($submittedId !== '') {
            $site = $this->findSite($account, $submittedId);
            if ($existing !== null && (int) $existing['id'] !== (int) $site['id']) {
                return $back->with('mlm_error', 'This website URL is already registered.');
            }
            $this->sites($account)->where('id', $site['id'])->update(['name' => $name, 'base_url' => $url]);
            return redirect()->to(site_url('mlm/websites') . '?site=' . $site['id'])->withCookies()
                ->with('mlm_success', 'Website details updated.');
        }
        if ($existing === null) {
            $db = db_connect();
            $db->table('managed_sites')->insert([
                'company_id' => $account['company_id'], 'name' => $name, 'base_url' => $url,
                'public_key' => bin2hex(random_bytes(16)),
            ]);
            $id = $db->insertID();
        } else {
            $id = $existing['id'];
        }
        return redirect()->to(site_url('mlm/websites') . '?site=' . $id)->withCookies()
            ->with('mlm_success', 'Website registered. Its adapter can read published pages from the feed.');
    }

    public function savePage(string $id)
    {
        $account = $this->adminAccount();
        if ($account === null) {
            return $this->index()->withCookies();
        }
        $isNewPage = $this->field('page_action') === 'new';
        if (! $this->canDelegated($account, 'Website', 'websites', $isNewPage ? 'add' : 'edit')) {
            throw PageNotFoundException::forPageNotFound();
        }
        $site = $this->findSite($account, $id);
        $slug = $this->field('slug');
        $title = $this->field('title');
        if ($this->field('page_action') === 'new') {
            $base = substr(trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($title)), '-'), 0, 85);
            $base = rtrim($base, '-') ?: 'page';
            $slug = $base;
            for ($suffix = 2; isset(self::BUILT_INS[$slug]) || $this->pages($site)->where('slug', $slug)->countAllResults() > 0; $suffix++) {
                $slug = $base . '-' . $suffix;
            }
        }
        $summary = $this->field('summary');
        $body = $this->field('body');
        $format = $this->field('body_format') ?: 'text';
        $image = $this->field('image_url');
        $layout = $this->field('layout');
        $photos = $layout === 'gallery' ? array_values(array_filter(array_map('trim', preg_split('/\R/', $body)))) : [];
        $editQuery = ['site' => $id, 'page' => $slug];
        $back = redirect()->to(site_url('mlm/websites') . '?' . http_build_query($editQuery))->withCookies();
        if (! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug) || strlen($slug) > 100
            || $title === '' || mb_strlen($title) > 160 || mb_strlen($summary) > 250 || mb_strlen($body) > 18000
            || ($image !== '' && ! $this->webUrl($image)) || ! isset(self::LAYOUTS[$layout]) || ! in_array($format, ['text', 'html'], true)) {
            return redirect()->to(site_url('mlm/websites') . '?' . http_build_query($editQuery + ['new' => 1]))->withCookies()
                ->withInput()->with('mlm_error', 'Check the slug, text lengths, image URL and layout.');
        }
        $blocks = [];
        $submitted = $this->request->getPost('sections');
        foreach (is_array($submitted) ? array_slice($submitted, 0, 30) : [] as $block) {
            $heading = is_string($block['title'] ?? null) ? trim($block['title']) : '';
            $text = is_string($block['text'] ?? null) ? trim($block['text']) : '';
            if ($heading !== '' || $text !== '') {
                $blocks[] = [
                    'title' => mb_substr($heading, 0, 160),
                    'text' => mb_substr($text, 0, 1000),
                    'position' => $slug === 'home' ? 'after_hero' : 'after_content',
                ];
            }
        }
        $uploads = array_filter($this->request->getFileMultiple('gallery_uploads') ?? [], static fn ($file) => $file->getError() !== UPLOAD_ERR_NO_FILE);
        $cover = $this->request->getFile('image_upload');
        $hasCover = $cover !== null && $cover->getError() !== UPLOAD_ERR_NO_FILE;
        if ($layout === 'gallery' && (count($photos) + count($uploads) < 1 || count($photos) + count($uploads) > 40
                || array_filter($photos, fn ($url) => ! $this->webUrl($url)))) {
            return $back->withInput()->with('mlm_error', 'Enter 1 to 40 valid image URLs, one per line.');
        }
        try {
            if ($hasCover) {
                $image = $this->storeImage($cover);
            }
            if ($layout === 'gallery') {
                foreach ($uploads as $photo) {
                    $photos[] = $this->storeImage($photo);
                }
            }
        } catch (\DomainException $error) {
            return $back->withInput()->with('mlm_error', $error->getMessage());
        }
        $hidden = $this->request->getPost('hidden_sections');
        $hidden = $slug === 'home' && is_array($hidden)
            ? array_values(array_intersect(array_keys(self::HOME_SECTIONS), array_filter($hidden, 'is_string'))) : [];
        $data = [
            'title' => $title, 'summary' => $summary, 'body' => $body, 'body_format' => $format, 'image_url' => $image, 'layout' => $layout,
            'published' => $this->field('published') === '1', 'show_in_menu' => $this->field('show_in_menu') === '1',
            'sections' => json_encode($blocks, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE),
            'hidden_sections' => json_encode($hidden, JSON_THROW_ON_ERROR),
        ];
        if ($layout === 'gallery') {
            $data['body'] = implode("\n", $photos);
            $data['body_format'] = 'text';
        }
        // Hinglish: site aur slug unique hain, isliye dobara save karne par wahi page update hota hai.
        $saved = db_connect()->table('managed_site_pages')->upsert($data + ['site_id' => $site['id'], 'slug' => $slug]);
        return $back->with($saved ? 'mlm_success' : 'mlm_error', $saved ? 'Page saved.' : 'Page could not be saved.');
    }

    public function feed(string $key)
    {
        if (! preg_match('/^[a-f0-9]{32}$/D', $key)) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Site not found.']);
        }
        $site = db_connect()->table('managed_sites')->where('public_key', $key)->get()->getRowArray();
        if ($site === null) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Site not found.']);
        }
        $pages = $this->pages($site)->select('slug, title, summary, body, body_format, image_url, layout, show_in_menu, sections, hidden_sections')
            ->where('published', 1)->orderBy('title')->get()->getResultArray();
        foreach ($pages as &$page) {
            $page['sections'] = json_decode($page['sections'] ?? '', true) ?: [];
            foreach ($page['sections'] as &$section) {
                $section['position'] = $page['slug'] === 'home' ? 'after_hero' : 'after_content';
            }
            unset($section);
            $page['hidden_sections'] = json_decode($page['hidden_sections'] ?? '', true) ?: [];
            if ($page['layout'] === 'gallery') {
                $page['images'] = explode("\n", $page['body']);
                $page['body'] = '';
            } elseif ($page['body_format'] === 'html') {
                $page['body'] = $this->formatHtml($page['body']);
            }
        }
        unset($page);
        // Hinglish: index page ko frontend ke built-in Hero se pehle clear signal do.
        $homePage = null;
        foreach ($pages as $page) {
            if (($page['slug'] ?? '') === 'home') {
                $homePage = $page;
                $homePage['replace_home_layout'] = true;
                $homePage['hide_hero'] = in_array('hero', $homePage['hidden_sections'] ?? [], true);
                $homePage['sections_position'] = 'after_hero';
                break;
            }
        }
        $db = db_connect();
        $visible = ['company_id' => $site['company_id'], 'archived' => 0, 'record_status' => 'active', 'website_published' => 1];
        $courses = $db->table('lms_courses')->select('title AS name, field_category AS category, field_duration_months AS duration_months')
            ->where($visible)->orderBy('title')->get()->getResultArray();
        $subjectRows = $db->table('lms_subjects')->select('title, field_course')
            ->where($visible)->orderBy('title')->get()->getResultArray();
        $topics = [];
        foreach ($db->table('lms_topics')->select('title, field_subject, field_course')->where($visible)->orderBy('title')->get()->getResultArray() as $topic) {
            $topics[$topic['field_course'] ?? ''][$topic['field_subject']][] = $topic['title'];
        }
        $subjectNames = array_count_values(array_column($subjectRows, 'title'));
        $subjects = [];
        foreach ($subjectRows as $subject) {
            $subjects[$subject['field_course']][] = [
                'name' => $subject['title'],
                'topics' => array_values(array_unique(array_merge(
                    $topics[$subject['field_course']][$subject['title']] ?? [],
                    $subjectNames[$subject['title']] === 1 ? ($topics[''][$subject['title']] ?? []) : []
                ))),
            ];
        }
        foreach ($courses as &$course) {
            $course['subjects'] = $subjects[$course['name']] ?? [];
        }
        unset($course);
        return $this->response->setHeader('Cache-Control', 'no-store')->setJSON([
            'pages' => $pages,
            'home_page' => $homePage,
            'courses' => $courses,
        ]);
    }

    private function adminAccount(): ?array
    {
        // Hinglish: owner aur delegated demo login dono apni company website manage kar sakte hain.
        $account = $this->account(true);
        if ($account !== null && ($account['company_id'] === null || $account['member_id'] !== null)) {
            throw PageNotFoundException::forPageNotFound();
        }
        if ($account !== null && ! $this->canDelegated($account, 'Website', 'websites', 'view')) {
            throw PageNotFoundException::forPageNotFound();
        }
        return $account;
    }

    private function sites(array $account)
    {
        return db_connect()->table('managed_sites')->where('company_id', $account['company_id']);
    }

    private function findSite(array $account, string $id): array
    {
        $site = ctype_digit($id) ? $this->sites($account)->where('id', $id)->get()->getRowArray() : null;
        return $site ?? throw PageNotFoundException::forPageNotFound();
    }

    private function pages(array $site)
    {
        return db_connect()->table('managed_site_pages')->where('site_id', $site['id']);
    }

    private function webUrl(string $url): bool
    {
        return strlen($url) <= 250 && filter_var($url, FILTER_VALIDATE_URL) !== false
            && in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true)
            && parse_url($url, PHP_URL_USER) === null;
    }

    private function storeImage(\CodeIgniter\HTTP\Files\UploadedFile $file): string
    {
        $image = \App\Libraries\WebpImage::upload($file, 3 * 1024 * 1024, 5000);
        $directory = WRITEPATH . 'uploads/website-media';
        if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
            throw new \DomainException('The website image folder is unavailable.');
        }
        $name = bin2hex(random_bytes(16)) . '.webp';
        if (file_put_contents($directory . DIRECTORY_SEPARATOR . $name, $image) === false) {
            throw new \DomainException('The website image could not be saved.');
        }
        return site_url('website-media/' . $name);
    }

    public function media(string $name)
    {
        if (! preg_match('/^[a-f0-9]{32}\.(png|jpg|webp)$/D', $name, $parts)) {
            throw PageNotFoundException::forPageNotFound();
        }
        $path = WRITEPATH . 'uploads/website-media/' . $name;
        if (! is_file($path)) {
            throw PageNotFoundException::forPageNotFound();
        }
        $query = db_connect()->table('managed_site_pages p')
            ->join('managed_sites s', 's.id = p.site_id')
            ->groupStart()->like('p.image_url', '/' . $name, 'before')->orLike('p.body', '/' . $name)->groupEnd();
        $account = $this->account(true);
        $query->groupStart()->where('p.published', 1);
        if ($account !== null && $account['company_id'] !== null && $account['member_id'] === null && $account['demo_modules'] === null) {
            $query->orWhere('s.company_id', $account['company_id']);
        }
        if ($query->groupEnd()->countAllResults() === 0) {
            throw PageNotFoundException::forPageNotFound();
        }
        return $this->response->setContentType(match ($parts[1]) {
            'png' => 'image/png', 'jpg' => 'image/jpeg', 'webp' => 'image/webp',
        })->setHeader('X-Content-Type-Options', 'nosniff')->setBody(file_get_contents($path));
    }

    private function formatHtml(string $html): string
    {
        // Hinglish: HTML mode mein page ko actual render karo, lekin script/event handler hatao.
        // Full document paste hone par wrapper ke andar duplicate html/head/body tags avoid karte hain.
        $html = preg_replace('/<!doctype\s+html\s*>/i', '', $html) ?? $html;
        $html = preg_replace('/<\/?(?:html|head|body)(?:\s[^>]*)?>/i', '', $html) ?? $html;
        $html = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $html) ?? $html;
        $html = preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html) ?? $html;
        $html = preg_replace('/\b(?:href|src)\s*=\s*(["\'])\s*javascript:[^"\']*\1/i', '$1#$1', $html) ?? $html;
        return $html;
    }
}
