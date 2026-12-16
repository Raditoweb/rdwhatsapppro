<?php
/**
 * WhatsAppProModel – one support agent (row of `rd_whatsapppro`)
 *
 * @author    Raditoweb.com
 * @copyright Raditoweb.com
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class WhatsAppProModel extends ObjectModel
{
    /** Agent photos live in the module folder (kept from the paid version). */
    const IMAGE_DIR = 'views/img/agents/';
    const DEFAULT_IMAGE = '_agent.svg';
    const MAX_IMAGE_BYTES = 2097152;

    /** @var int */
    public $id_row;

    /** @var string */
    public $agent_name;

    /** @var string International number, digits only (e.g. 989121234567) */
    public $agent_phone;

    /** @var string */
    public $agent_department;

    /** @var string|null File name inside IMAGE_DIR */
    public $agent_image;

    /** @var string|null Working hours as JSON {"days":[6,0,1],"from":"09:00","to":"18:00"}; empty = always available */
    public $agent_hours;

    /** @var int */
    public $position;

    /** @var bool */
    public $active;

    /** Field sizes follow the existing table (char(32) / char(254)). */
    public static $definition = array(
        'table'     => 'rd_whatsapppro',
        'primary'   => 'id_row',
        'multilang' => false,
        'fields'    => array(
            'agent_name'       => array('type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => true, 'size' => 32),
            'agent_phone'      => array('type' => self::TYPE_STRING, 'validate' => 'isPhoneNumber', 'required' => true, 'size' => 32),
            'agent_department' => array('type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'size' => 32),
            'agent_image'      => array('type' => self::TYPE_STRING, 'validate' => 'isFileName', 'size' => 254, 'allow_null' => true),
            'agent_hours'      => array('type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 255, 'allow_null' => true),
            'position'         => array('type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'),
            'active'           => array('type' => self::TYPE_BOOL, 'validate' => 'isBool'),
        ),
    );

    public function delete()
    {
        $image = $this->agent_image;
        $result = parent::delete();
        if ($result) {
            self::deleteAgentImage($image);
        }
        return $result;
    }

    /**
     * Active agents, in display order.
     *
     * @return array
     */
    public static function getAgents()
    {
        $sql = new DbQuery();
        $sql->select('*');
        $sql->from('rd_whatsapppro', 'rdw');
        $sql->where('rdw.active = 1');
        $sql->orderBy('rdw.position ASC, rdw.id_row ASC');

        $rows = Db::getInstance()->executeS($sql);
        return is_array($rows) ? $rows : array();
    }

    /**
     * Phone of the active agent by id.
     *
     * @param int $idRow
     * @return string|false
     */
    public static function getAgentPhoneById($idRow)
    {
        $sql = new DbQuery();
        $sql->select('agent_phone');
        $sql->from('rd_whatsapppro');
        $sql->where('active = 1');
        $sql->where('id_row = ' . (int)$idRow);

        return Db::getInstance()->getValue($sql);
    }

    /**
     * Phone for a button (product page / order): the chosen agent; with none chosen,
     * or the chosen one disabled / deleted, the first agent online, else the first active.
     *
     * @param int $idRow
     * @return string|false
     */
    public static function getButtonPhone($idRow)
    {
        if ($idRow > 0) {
            $phone = self::getAgentPhoneById($idRow);
            if ($phone) {
                return $phone;
            }
        }
        $online = self::getAgentsWithStatus(true);
        if ($online) {
            return $online[0]['agent_phone'];
        }
        $agents = self::getAgents();
        return $agents ? $agents[0]['agent_phone'] : false;
    }

    /**
     * Adds the columns of newer versions to an existing table (install over kept data,
     * upgrade). Idempotent.
     *
     * @return bool
     */
    public static function ensureSchema()
    {
        $table = _DB_PREFIX_ . 'rd_whatsapppro';
        $db = Db::getInstance();
        if (!$db->executeS('SHOW TABLES LIKE \'' . pSQL($table) . '\'')) {
            return false;
        }
        if (!$db->executeS('SHOW COLUMNS FROM `' . $table . '` LIKE \'agent_hours\'')) {
            return (bool)$db->execute('ALTER TABLE `' . $table . '` ADD `agent_hours` varchar(255) DEFAULT NULL AFTER `agent_image`');
        }
        return true;
    }

    // -------------------------------------------------------------------------
    // Working hours
    // -------------------------------------------------------------------------

    /** Weekdays in Persian week order (keys as PHP date('w'): 0 = Sunday). */
    public static function weekDays()
    {
        return array(
            6 => 'شنبه', 0 => 'یکشنبه', 1 => 'دوشنبه', 2 => 'سه‌شنبه',
            3 => 'چهارشنبه', 4 => 'پنجشنبه', 5 => 'جمعه',
        );
    }

    /**
     * Decoded working hours, or null when the agent is always available.
     *
     * @param string|null $json
     * @return array|null ['days' => int[], 'from' => 'HH:MM', 'to' => 'HH:MM']
     */
    public static function parseHours($json)
    {
        $data = json_decode((string)$json, true);
        if (!is_array($data) || empty($data['days']) || !is_array($data['days'])) {
            return null;
        }
        $from = self::normalizeTime(isset($data['from']) ? $data['from'] : '');
        $to = self::normalizeTime(isset($data['to']) ? $data['to'] : '');
        if ($from === '' || $to === '' || $from === $to) {
            return null;
        }
        $days = array();
        foreach ($data['days'] as $d) {
            $d = (int)$d;
            if ($d >= 0 && $d <= 6) {
                $days[$d] = $d;
            }
        }
        return $days ? array('days' => array_values($days), 'from' => $from, 'to' => $to) : null;
    }

    /** "9", "9:5", "۰۹:۳۰" → "09:00" / "09:05" / "09:30"; '' when not a time. */
    public static function normalizeTime($time)
    {
        $time = strtr(trim((string)$time), array(
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9', '.' => ':',
        ));
        if (!preg_match('/^(\d{1,2})(?::(\d{1,2}))?$/', $time, $m)) {
            return '';
        }
        $h = (int)$m[1];
        $i = isset($m[2]) ? (int)$m[2] : 0;
        if ($h > 24 || $i > 59 || ($h === 24 && $i > 0)) {
            return '';
        }
        return sprintf('%02d:%02d', $h, $i);
    }

    /** Current time in the shop's time zone (PS_TIMEZONE). */
    public static function shopNow()
    {
        $tz = (string)Configuration::get('PS_TIMEZONE');
        try {
            return new DateTime('now', new DateTimeZone($tz !== '' ? $tz : date_default_timezone_get()));
        } catch (\Exception $e) {
            return new DateTime('now');
        }
    }

    /**
     * Is the agent inside working hours? A range past midnight (22:00–02:00)
     * belongs to the day it starts on.
     *
     * @param array|null $hours parseHours() result
     * @param DateTime $now
     * @return bool
     */
    public static function isOnline($hours, DateTime $now)
    {
        if (!$hours) {
            return true;
        }
        $day = (int)$now->format('w');
        $time = $now->format('H:i');
        if ($hours['from'] < $hours['to']) {
            return in_array($day, $hours['days'], true) && $time >= $hours['from'] && $time < $hours['to'];
        }
        // Overnight: tonight after "from", or this morning before "to" (yesterday's shift).
        $yesterday = ($day + 6) % 7;
        return (in_array($day, $hours['days'], true) && $time >= $hours['from'])
            || (in_array($yesterday, $hours['days'], true) && $time < $hours['to']);
    }

    /**
     * When an offline agent is back: days from today, weekday and time.
     *
     * @param array $hours
     * @param DateTime $now
     * @return array|null ['in' => int, 'weekday' => int, 'time' => 'HH:MM']
     */
    public static function nextOpening($hours, DateTime $now)
    {
        if (!$hours) {
            return null;
        }
        $today = (int)$now->format('w');
        $time = $now->format('H:i');
        for ($i = 0; $i <= 7; $i++) {
            $day = ($today + $i) % 7;
            if (!in_array($day, $hours['days'], true) || ($i === 0 && $time >= $hours['from'])) {
                continue;
            }
            return array('in' => $i, 'weekday' => $day, 'time' => $hours['from']);
        }
        return null;
    }

    /**
     * Active agents for the front with: online, has_hours, offline_text, image_url.
     *
     * @param bool $onlineOnly Leave offline agents out
     * @return array
     */
    public static function getAgentsWithStatus($onlineOnly = false)
    {
        $now = self::shopNow();
        $days = self::weekDays();
        $result = array();
        foreach (self::getAgents() as $agent) {
            $hours = self::parseHours(isset($agent['agent_hours']) ? $agent['agent_hours'] : '');
            $agent['has_hours'] = (bool)$hours;
            $agent['online'] = self::isOnline($hours, $now);
            $agent['offline_text'] = '';
            if (!$agent['online']) {
                if ($onlineOnly) {
                    continue;
                }
                $next = self::nextOpening($hours, $now);
                if ($next) {
                    if ($next['in'] === 0) {
                        $agent['offline_text'] = sprintf('پاسخ از ساعت %s', $next['time']);
                    } elseif ($next['in'] === 1) {
                        $agent['offline_text'] = sprintf('پاسخ از فردا ساعت %s', $next['time']);
                    } else {
                        $agent['offline_text'] = sprintf('پاسخ از %s ساعت %s', $days[$next['weekday']], $next['time']);
                    }
                }
            }
            $agent['image_url'] = self::imageUrl($agent['agent_image']);
            $result[] = $agent;
        }
        return $result;
    }

    /** Next free position for a new agent. */
    public static function nextPosition()
    {
        return 1 + (int)Db::getInstance()->getValue('SELECT MAX(`position`) FROM `' . _DB_PREFIX_ . 'rd_whatsapppro`');
    }

    /**
     * Number as WhatsApp expects it: international, digits only.
     * Accepts Persian / Arabic digits, spaces, dashes, "+", "00"; a local Iranian
     * mobile (09xx… or 9xx…) gets the 98 country code. Already-international
     * numbers are kept as they are (saving twice no longer adds 98 again).
     *
     * @param string $phone
     * @return string Empty when the number is not usable
     */
    public static function normalizePhone($phone)
    {
        $phone = strtr((string)$phone, array(
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ));
        $phone = preg_replace('/\D+/', '', $phone);
        if (strpos($phone, '00') === 0) {
            $phone = substr($phone, 2);
        }
        if (preg_match('/^0(9\d{9})$/', $phone, $m)) {
            $phone = '98' . $m[1];
        } elseif (preg_match('/^9\d{9}$/', $phone)) {
            $phone = '98' . $phone;
        }
        return (strlen($phone) >= 8 && strlen($phone) <= 15) ? $phone : '';
    }

    // -------------------------------------------------------------------------
    // Photos
    // -------------------------------------------------------------------------

    public static function imageDir()
    {
        return _PS_MODULE_DIR_ . 'rdwhatsapppro/' . self::IMAGE_DIR;
    }

    /** Public URL of an agent photo, or the default avatar. */
    public static function imageUrl($file)
    {
        $file = basename((string)$file);
        if ($file === '' || !is_file(self::imageDir() . $file)) {
            $file = self::DEFAULT_IMAGE;
        }
        return __PS_BASE_URI__ . 'modules/rdwhatsapppro/' . self::IMAGE_DIR . $file;
    }

    /**
     * Saves an uploaded photo: the new file name, '' when nothing was uploaded,
     * or false with $error set.
     *
     * @param array $file Entry of $_FILES
     * @param string $error
     * @return string|false
     */
    public static function saveUpload($file, &$error)
    {
        $error = '';
        if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return '';
        }
        $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, array('jpg', 'jpeg', 'png', 'gif', 'webp'), true)) {
            $error = 'type';
            return false;
        }
        $check = ImageManager::validateUpload($file, self::MAX_IMAGE_BYTES);
        if ($check) {
            $error = $check;
            return false;
        }
        $name = md5(uniqid('', true)) . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], self::imageDir() . $name)) {
            $error = 'move';
            return false;
        }
        return $name;
    }

    public static function deleteAgentImage($file)
    {
        $file = basename((string)$file);
        if ($file === '' || $file === self::DEFAULT_IMAGE || $file === 'index.php') {
            return;
        }
        $path = self::imageDir() . $file;
        if (is_file($path)) {
            @unlink($path);
        }
    }

    /** Uninstall with data removal: every uploaded photo. */
    public static function deleteAllAgentImages()
    {
        $rows = Db::getInstance()->executeS('SELECT `agent_image` FROM `' . _DB_PREFIX_ . 'rd_whatsapppro`');
        foreach ((array)$rows as $row) {
            self::deleteAgentImage($row['agent_image']);
        }
    }
}
