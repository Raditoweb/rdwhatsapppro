<?php
/**
 * Agents – list, add and edit the people customers can message on WhatsApp.
 *
 * @author    Raditoweb.com
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}
if (!class_exists('RadiWhatsAppHelper', false)) {
    require_once _PS_MODULE_DIR_ . 'rdwhatsapppro/classes/AutoloadRadiWhatsApp.php';
}

class AdminWhatsAppProAgentController extends ModuleAdminController
{
    use RadiWhatsAppAdminCompat;

    public function __construct()
    {
        $this->bootstrap = true;
        $this->lang = false;
        $this->table = 'rd_whatsapppro';
        $this->className = 'WhatsAppProModel';
        $this->identifier = 'id_row';
        $this->list_id = 'rd_whatsapppro';
        $this->_defaultOrderBy = 'position';
        $this->_defaultOrderWay = 'ASC';

        parent::__construct();

        $this->fields_list = array(
            'id_row' => array(
                'title' => $this->l('شناسه'),
                'align' => 'center',
                'class' => 'fixed-width-xs',
                'filter_key' => 'a!id_row',
            ),
            'agent_image' => array(
                'title' => $this->l('تصویر'),
                'align' => 'center',
                'callback' => 'renderImageCell',
                'orderby' => false,
                'search' => false,
                'class' => 'fixed-width-sm',
            ),
            'agent_name' => array(
                'title' => $this->l('نام'),
            ),
            'agent_department' => array(
                'title' => $this->l('سمت'),
            ),
            'agent_phone' => array(
                'title' => $this->l('شماره واتساپ'),
                'class' => 'fixed-width-lg',
            ),
            'agent_hours' => array(
                'title' => $this->l('ساعت کاری'),
                'callback' => 'renderHoursCell',
                'orderby' => false,
                'search' => false,
            ),
            'position' => array(
                'title' => $this->l('ترتیب'),
                'align' => 'center',
                'class' => 'fixed-width-xs',
            ),
            'active' => array(
                'title' => $this->l('فعال'),
                'align' => 'center',
                'active' => 'status',
                'type' => 'bool',
                'class' => 'fixed-width-sm',
                'filter_key' => 'a!active',
            ),
        );

        $this->bulk_actions = array(
            'delete' => array(
                'text' => $this->l('حذف انتخاب‌شده‌ها'),
                'icon' => 'icon-trash',
                'confirm' => $this->l('پشتیبان‌های انتخاب‌شده حذف شوند؟'),
            ),
        );
    }

    public function initContent()
    {
        parent::initContent();
        RadiWhatsAppHelper::MainDetailModule($this->module, 'Agent');
        $this->context->smarty->assign('ValueTab', $this->ShowContent());
        $content = $this->context->smarty->fetch(
            _PS_MODULE_DIR_ . $this->module->name . '/core/views/templates/modulePanel.tpl'
        );
        $this->context->smarty->assign(array('content' => $content));
    }

    public function ShowContent()
    {
        // parent::initContent() already rendered what initProcess() chose: reuse it.
        $rendered = $this->rdRenderedContent();
        if ($rendered !== '') {
            return $rendered;
        }
        if ($this->display === 'edit' || $this->display === 'add') {
            return $this->renderForm();
        }
        return $this->renderList();
    }

    public function renderList()
    {
        $this->addRowAction('edit');
        $this->addRowAction('delete');
        $this->toolbar_title = $this->l('پشتیبان‌ها');
        return parent::renderList();
    }

    public function initPageHeaderToolbar()
    {
        if (empty($this->display)) {
            $this->page_header_toolbar_btn['new_agent'] = array(
                'href' => self::$currentIndex . '&add' . $this->table . '&token=' . $this->token,
                'desc' => $this->l('پشتیبان تازه'),
                'icon' => 'process-icon-new',
            );
        }
        parent::initPageHeaderToolbar();
    }

    /** List cell: small round photo. */
    public function renderImageCell($value, $row)
    {
        return '<img src="' . htmlspecialchars(WhatsAppProModel::imageUrl($value), ENT_QUOTES, 'UTF-8')
            . '" alt="" style="width:36px;height:36px;border-radius:50%;object-fit:cover">';
    }

    /** List cell: "شنبه، یکشنبه … · 09:00 تا 18:00" or "همیشه". */
    public function renderHoursCell($value, $row)
    {
        $hours = WhatsAppProModel::parseHours($value);
        if (!$hours) {
            return htmlspecialchars($this->l('همیشه'), ENT_QUOTES, 'UTF-8');
        }
        $names = array();
        foreach (WhatsAppProModel::weekDays() as $day => $name) {
            if (in_array($day, $hours['days'], true)) {
                $names[] = $name;
            }
        }
        $days = count($names) === 7 ? $this->l('هر روز') : implode('، ', $names);
        $status = WhatsAppProModel::isOnline($hours, WhatsAppProModel::shopNow())
            ? '<span class="label label-success">' . $this->l('آنلاین') . '</span>'
            : '<span class="label label-default">' . $this->l('آفلاین') . '</span>';
        return htmlspecialchars($days . ' · ' . $hours['from'] . ' ' . $this->l('تا') . ' ' . $hours['to'], ENT_QUOTES, 'UTF-8')
            . ' ' . $status;
    }

    public function renderForm()
    {
        $image = '';
        $loaded = $this->object && Validate::isLoadedObject($this->object);
        if ($loaded) {
            $image = '<img src="' . htmlspecialchars(WhatsAppProModel::imageUrl($this->object->agent_image), ENT_QUOTES, 'UTF-8')
                . '" alt="" style="width:70px;height:70px;border-radius:50%;object-fit:cover;margin-bottom:6px"><br>';
        }

        $inputs = array(
            array(
                'type' => 'text',
                'label' => $this->l('نام'),
                'name' => 'agent_name',
                'required' => true,
                'maxlength' => 32,
                'class' => 'fixed-width-xxl',
            ),
            array(
                'type' => 'text',
                'label' => $this->l('سمت'),
                'name' => 'agent_department',
                'maxlength' => 32,
                'class' => 'fixed-width-xxl',
                'desc' => $this->l('مثلاً «فروش» یا «پشتیبانی فنی». اختیاری.'),
            ),
            array(
                'type' => 'text',
                'label' => $this->l('شماره واتساپ'),
                'name' => 'agent_phone',
                'required' => true,
                'class' => 'fixed-width-xl',
                'desc' => $this->l('مثلاً 09121234567 یا با کد کشور 989121234567. شماره باید حساب واتساپ فعال داشته باشد.'),
            ),
            array(
                'type' => 'file',
                'label' => $this->l('تصویر'),
                'name' => 'agent_image_file',
                'desc' => $image . $this->l('مربعی، دست‌کم 100×100 پیکسل؛ jpg، png یا webp تا 2 مگابایت. بدون تصویر، آواتار پیش‌فرض نمایش داده می‌شود.'),
            ),
        );
        if ($loaded && $this->object->agent_image) {
            $inputs[] = array(
                'type' => 'switch',
                'label' => $this->l('حذف تصویر فعلی'),
                'name' => 'agent_image_delete',
                'is_bool' => true,
                'values' => array(
                    array('id' => 'img_del_on', 'value' => 1, 'label' => $this->l('بله')),
                    array('id' => 'img_del_off', 'value' => 0, 'label' => $this->l('خیر')),
                ),
            );
        }
        $dayOptions = array();
        foreach (WhatsAppProModel::weekDays() as $day => $name) {
            $dayOptions[] = array('id' => $day, 'name' => $name);
        }
        $inputs[] = array(
            'type' => 'checkbox',
            'label' => $this->l('روزهای کاری'),
            'name' => 'agent_days',
            'values' => array('query' => $dayOptions, 'id' => 'id', 'name' => 'name'),
            'desc' => $this->l('هیچ روزی انتخاب نشود = پشتیبان همیشه در دسترس است. ساعت بر اساس منطقه زمانی فروشگاه حساب می‌شود.'),
        );
        $inputs[] = array(
            'type' => 'text',
            'label' => $this->l('از ساعت'),
            'name' => 'agent_from',
            'class' => 'fixed-width-sm',
            'placeholder' => '09:00',
        );
        $inputs[] = array(
            'type' => 'text',
            'label' => $this->l('تا ساعت'),
            'name' => 'agent_to',
            'class' => 'fixed-width-sm',
            'placeholder' => '18:00',
            'desc' => $this->l('بیرون از این ساعت، پشتیبان در جعبه «آفلاین» نشان داده می‌شود (یا پنهان، طبق تنظیم «جعبه گفت‌وگو»). بازه‌ی شبانه مثل 22:00 تا 02:00 هم درست است.'),
        );
        $inputs[] = array(
            'type' => 'text',
            'label' => $this->l('ترتیب'),
            'name' => 'position',
            'class' => 'fixed-width-sm',
            'desc' => $this->l('عدد کمتر، بالاتر در جعبه نمایش داده می‌شود.'),
        );
        $inputs[] = array(
            'type' => 'switch',
            'label' => $this->l('فعال'),
            'name' => 'active',
            'is_bool' => true,
            'values' => array(
                array('id' => 'active_on', 'value' => 1, 'label' => $this->l('بله')),
                array('id' => 'active_off', 'value' => 0, 'label' => $this->l('خیر')),
            ),
        );

        $this->fields_form = array(
            'legend' => array('title' => $this->l('پشتیبان'), 'icon' => 'icon-user'),
            'input' => $inputs,
            'submit' => array('title' => $this->l('ذخیره')),
        );

        $this->fields_value = array('agent_image_delete' => 0, 'agent_from' => '', 'agent_to' => '');
        $hours = $loaded ? WhatsAppProModel::parseHours($this->object->agent_hours) : null;
        if (Tools::isSubmit('submitAdd' . $this->table)) {
            // Failed save: show what was typed.
            $this->fields_value['agent_from'] = (string)Tools::getValue('agent_from');
            $this->fields_value['agent_to'] = (string)Tools::getValue('agent_to');
            foreach (array_keys(WhatsAppProModel::weekDays()) as $day) {
                $this->fields_value['agent_days_' . $day] = (bool)Tools::getValue('agent_days_' . $day);
            }
        } else {
            if ($hours) {
                $this->fields_value['agent_from'] = $hours['from'];
                $this->fields_value['agent_to'] = $hours['to'];
            }
            foreach (array_keys(WhatsAppProModel::weekDays()) as $day) {
                $this->fields_value['agent_days_' . $day] = $hours && in_array($day, $hours['days'], true);
            }
        }
        if (!$loaded) {
            $this->fields_value['position'] = WhatsAppProModel::nextPosition();
            $this->fields_value['active'] = 1;
        }

        return parent::renderForm();
    }

    /** Normalises the input, saves the photo, then lets PrestaShop validate and save. */
    public function processSave()
    {
        $phone = WhatsAppProModel::normalizePhone(Tools::getValue('agent_phone'));
        if ($phone === '') {
            $this->errors[] = $this->l('شماره واتساپ معتبر نیست. شماره را با کد کشور یا به شکل 09121234567 وارد کنید.');
            $this->display = Tools::getValue($this->identifier) ? 'edit' : 'add';
            return false;
        }
        $_POST['agent_phone'] = $phone;
        $_POST['agent_name'] = trim((string)Tools::getValue('agent_name'));
        $_POST['agent_department'] = trim((string)Tools::getValue('agent_department'));
        $_POST['position'] = max(0, (int)Tools::getValue('position'));

        // Working hours: no day ticked = always available.
        $days = array();
        foreach (array_keys(WhatsAppProModel::weekDays()) as $day) {
            if (Tools::getValue('agent_days_' . $day)) {
                $days[] = $day;
            }
        }
        $_POST['agent_hours'] = '';
        if ($days) {
            $from = WhatsAppProModel::normalizeTime(Tools::getValue('agent_from'));
            $to = WhatsAppProModel::normalizeTime(Tools::getValue('agent_to'));
            if ($from === '' || $to === '' || $from === $to) {
                $this->errors[] = $this->l('ساعت کاری را به شکل 09:00 و 18:00 وارد کنید (ساعت شروع و پایان یکی نباشد).');
                $this->display = Tools::getValue($this->identifier) ? 'edit' : 'add';
                return false;
            }
            $_POST['agent_hours'] = json_encode(array('days' => $days, 'from' => $from, 'to' => $to));
        }

        $id = (int)Tools::getValue($this->identifier);
        $old = $id ? new WhatsAppProModel($id) : null;
        $oldImage = ($old && Validate::isLoadedObject($old)) ? (string)$old->agent_image : '';

        $uploadError = '';
        $newImage = WhatsAppProModel::saveUpload(isset($_FILES['agent_image_file']) ? $_FILES['agent_image_file'] : array(), $uploadError);
        if ($newImage === false) {
            $this->errors[] = ($uploadError === 'type' || $uploadError === 'move')
                ? $this->l('تصویر ذخیره نشد: فقط jpg، png، gif یا webp تا 2 مگابایت.')
                : $uploadError;
            $this->display = $id ? 'edit' : 'add';
            return false;
        }

        if ($newImage !== '') {
            $_POST['agent_image'] = $newImage;
        } elseif (Tools::getValue('agent_image_delete')) {
            $_POST['agent_image'] = '';
        } else {
            $_POST['agent_image'] = $oldImage;
        }

        $result = parent::processSave();

        if ($result && $this->object && Validate::isLoadedObject($this->object)) {
            if ($oldImage !== '' && $oldImage !== (string)$this->object->agent_image) {
                WhatsAppProModel::deleteAgentImage($oldImage);
            }
        } elseif ($newImage !== '') {
            // Save failed: do not leave the uploaded file behind.
            WhatsAppProModel::deleteAgentImage($newImage);
        }
        return $result;
    }
}
