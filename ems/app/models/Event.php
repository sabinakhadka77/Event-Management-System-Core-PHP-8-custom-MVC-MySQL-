<?php
class Event
{
    /** Effective status derived from stored status + clock. */
    const EFFECTIVE = "CASE WHEN e.event_status='cancelled' THEN 'cancelled'
        WHEN e.event_status='completed' OR e.end_datetime < NOW() THEN 'completed'
        WHEN e.start_datetime <= NOW() THEN 'ongoing' ELSE 'scheduled' END";
    const COUNT = "(SELECT COUNT(*) FROM registrations r WHERE r.event_id=e.id AND r.status='registered')";

    const SELECT = "SELECT e.*, c.name AS category_name, u.name AS organizer_name, u.organization AS organizer_org,
        " . self::EFFECTIVE . " AS effective_status, " . self::COUNT . " AS registered_count
        FROM events e JOIN categories c ON c.id=e.category_id JOIN users u ON u.id=e.organizer_id";

    /** Flip scheduled events whose end time has passed to 'completed'. */
    public static function syncCompleted(): void
    {
        Database::exec("UPDATE events SET event_status='completed' WHERE event_status='scheduled' AND end_datetime < NOW()");
    }

    public static function find(int $id): ?array { return Database::one(self::SELECT . ' WHERE e.id=?', [$id]); }

    public static function search(array $f, int $page, int $per = 9): array
    {
        $w = ['1=1']; $p = [];
        if (!empty($f['public'])) $w[] = "e.publication_status='published'";
        if (!empty($f['organizer_id'])) { $w[] = 'e.organizer_id=?'; $p[] = (int)$f['organizer_id']; }
        if (!empty($f['q'])) {
            $w[] = '(e.title LIKE ? OR e.description LIKE ? OR e.venue LIKE ?)';
            array_push($p, "%{$f['q']}%", "%{$f['q']}%", "%{$f['q']}%");
        }
        if (!empty($f['category'])) { $w[] = 'e.category_id=?'; $p[] = (int)$f['category']; }
        if (!empty($f['from'])) { $w[] = 'e.start_datetime >= ?'; $p[] = $f['from'] . ' 00:00:00'; }
        if (!empty($f['to']))   { $w[] = 'e.start_datetime <= ?'; $p[] = $f['to'] . ' 23:59:59'; }
        if (!empty($f['publication']) && in_array($f['publication'], ['draft', 'published'], true)) { $w[] = 'e.publication_status=?'; $p[] = $f['publication']; }
        $when = $f['when'] ?? '';
        if ($when === 'upcoming') $w[] = "e.end_datetime >= NOW() AND e.event_status <> 'cancelled'";
        elseif ($when === 'past') $w[] = "(e.end_datetime < NOW() OR e.event_status='completed')";
        elseif ($when === 'open') $w[] = "e.event_status='scheduled' AND NOW() BETWEEN e.registration_opens_at AND e.registration_closes_at AND e.start_datetime > NOW() AND " . self::COUNT . ' < e.capacity';
        $having = '';
        if (!empty($f['status']) && in_array($f['status'], ['scheduled', 'ongoing', 'completed', 'cancelled'], true)) { $having = ' HAVING effective_status = ' . Database::pdo()->quote($f['status']); }

        $where = implode(' AND ', $w);
        $order = ($when === 'past') ? 'e.start_datetime DESC' : 'e.start_datetime ASC';
        $total = (int)Database::value("SELECT COUNT(*) FROM (SELECT e.id, " . self::EFFECTIVE . " AS effective_status FROM events e WHERE $where$having) t", $p);
        $off = ($page - 1) * $per;
        $rows = Database::all(self::SELECT . " WHERE $where$having ORDER BY $order LIMIT $per OFFSET $off", $p);
        return ['rows' => $rows, 'total' => $total, 'pages' => max(1, (int)ceil($total / $per))];
    }

    public static function create(array $d): int
    {
        return Database::insert('INSERT INTO events (organizer_id,category_id,title,description,venue,start_datetime,end_datetime,
            registration_opens_at,registration_closes_at,capacity,image,publication_status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)', [
            $d['organizer_id'], $d['category_id'], $d['title'], $d['description'], $d['venue'], $d['start_datetime'], $d['end_datetime'],
            $d['registration_opens_at'], $d['registration_closes_at'], $d['capacity'], $d['image'] ?? null, $d['publication_status'] ?? 'draft']);
    }

    public static function update(int $id, array $d): void
    {
        $sql = 'UPDATE events SET category_id=?, title=?, description=?, venue=?, start_datetime=?, end_datetime=?,
            registration_opens_at=?, registration_closes_at=?, capacity=?';
        $p = [$d['category_id'], $d['title'], $d['description'], $d['venue'], $d['start_datetime'], $d['end_datetime'],
            $d['registration_opens_at'], $d['registration_closes_at'], $d['capacity']];
        if (array_key_exists('image', $d)) { $sql .= ', image=?'; $p[] = $d['image']; }
        if (isset($d['organizer_id'])) { $sql .= ', organizer_id=?'; $p[] = $d['organizer_id']; }
        Database::exec($sql . ' WHERE id=?', array_merge($p, [$id]));
    }

    public static function setPublication(int $id, string $s): void { Database::exec('UPDATE events SET publication_status=? WHERE id=?', [$s, $id]); }
    public static function setStatus(int $id, string $s): void { Database::exec('UPDATE events SET event_status=? WHERE id=?', [$s, $id]); }

    /** Server-side validation. $existing = current row when editing. Returns [clean, errors]. */
    public static function validate(array $in, ?array $existing = null): array
    {
        $v = new Validator();
        $d = [];
        $d['title'] = $v->required($in, 'title', 'Title', 150);
        $d['description'] = $v->required($in, 'description', 'Description', 5000);
        $d['venue'] = $v->required($in, 'venue', 'Venue', 200);
        $d['category_id'] = (int)($in['category_id'] ?? 0);
        if (!Category::find($d['category_id'])) $v->errors['category_id'] = 'Select a valid category.';

        $cap = $in['capacity'] ?? '';
        if (!ctype_digit(trim((string)$cap)) || (int)$cap < 1 || (int)$cap > 100000) $v->errors['capacity'] = 'Capacity must be a whole number between 1 and 100,000.';
        $d['capacity'] = (int)$cap;
        if ($existing && !isset($v->errors['capacity'])) {
            $reg = (int)Database::value("SELECT COUNT(*) FROM registrations WHERE event_id=? AND status='registered'", [$existing['id']]);
            if ($d['capacity'] < $reg) $v->errors['capacity'] = "Capacity cannot be lower than the $reg participants already registered.";
        }

        $s  = $v->datetime($in, 'start_datetime', 'Start');
        $en = $v->datetime($in, 'end_datetime', 'End');
        $ro = $v->datetime($in, 'registration_opens_at', 'Registration opening');
        $rc = $v->datetime($in, 'registration_closes_at', 'Registration closing');
        if ($s && $en && $en <= $s) $v->errors['end_datetime'] = 'End must be after the start.';
        if ($ro && $rc && $rc <= $ro) $v->errors['registration_closes_at'] = 'Registration must close after it opens.';
        if ($s && $rc && $rc > $s) $v->errors['registration_closes_at'] = 'Registration must close on or before the event starts.';
        $startChanged = !$existing || ($s && date('Y-m-d H:i:s', $s) !== $existing['start_datetime']);
        if ($s && $startChanged && $s < time()) $v->errors['start_datetime'] = 'Start cannot be in the past.';
        foreach (['start_datetime' => $s, 'end_datetime' => $en, 'registration_opens_at' => $ro, 'registration_closes_at' => $rc] as $k => $ts)
            $d[$k] = $ts ? date('Y-m-d H:i:s', $ts) : null;
        return [$d, $v->errors];
    }

    /** Handles optional image upload. Returns [filename|null, error|null]. */
    public static function handleUpload(array $file): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return [null, null];
        if ($file['error'] !== UPLOAD_ERR_OK) return [null, 'Image upload failed.'];
        if ($file['size'] > config('upload.max_bytes')) return [null, 'Image must be 2 MB or smaller.'];
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $ext = config('upload.mimes')[$mime] ?? null;
        if (!$ext || !@getimagesize($file['tmp_name'])) return [null, 'Only JPG, PNG or WEBP images are allowed.'];
        $name = bin2hex(random_bytes(12)) . '.' . $ext;
        if (!is_dir(UPLOAD_PATH)) mkdir(UPLOAD_PATH, 0755, true);
        if (!move_uploaded_file($file['tmp_name'], UPLOAD_PATH . '/' . $name)) return [null, 'Could not save the image.'];
        return [$name, null];
    }

    public static function deleteImage(?string $f): void
    {
        if ($f && preg_match('/^[a-f0-9]+\.(jpg|png|webp)$/', $f) && is_file(UPLOAD_PATH . '/' . $f)) @unlink(UPLOAD_PATH . '/' . $f);
    }

    public static function stats(?int $organizerId = null): array
    {
        $w = $organizerId ? 'WHERE e.organizer_id = ' . (int)$organizerId : '';
        $ev = Database::one("SELECT COUNT(*) total,
            SUM(e.publication_status='published') published, SUM(e.publication_status='draft') drafts,
            SUM(e.event_status='cancelled') cancelled,
            SUM(e.event_status<>'cancelled' AND e.end_datetime>=NOW()) upcoming FROM events e $w");
        $rg = Database::one("SELECT SUM(r.status='registered') active, SUM(r.status='cancelled') cancelled,
            SUM(r.status='registered' AND r.attendance_status='present') present,
            SUM(r.status='registered' AND r.attendance_status='absent') absent
            FROM registrations r JOIN events e ON e.id=r.event_id $w");
        return array_map(fn($x) => (int)$x, $ev + $rg);
    }
}
