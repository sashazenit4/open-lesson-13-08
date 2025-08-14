<?php
namespace Project\Iblock\Properties;

use Bitrix\Iblock;
use Bitrix\Main\ObjectException;

class TimesheetField
{
    /**
     * Метод возвращает массив описания собственного типа свойств
     * @return array
     */
    public static function GetUserTypeDescription(): array
    {
        return [
            'USER_TYPE_ID' => 'user_timesheet', // Уникальный идентификатор типа свойств
            'USER_TYPE' => 'TIMESHEET',
            'CLASS_NAME' => __CLASS__,
            'DESCRIPTION' => 'Расписание специалиста',
            'PROPERTY_TYPE' => Iblock\PropertyTable::TYPE_STRING,
            'ConvertToDB' => [__CLASS__, 'ConvertToDB'],
            'ConvertFromDB' => [__CLASS__, 'ConvertFromDB'],
            'GetPropertyFieldHtml' => [__CLASS__, 'GetPropertyFieldHtml'],
        ];
    }

    /**
     * Конвертация данных перед сохранением в БД
     * @param array $arProperty
     * @param array $value
     * @return array
     */
    public static function ConvertToDB(array $arProperty, array $value): array
    {
        if (!empty($value['VALUE']['TIME_FROM']) && !empty($value['VALUE']['TIME_TO'])) {
            try {
                $value['VALUE'] = base64_encode(serialize($value['VALUE']));
            } catch (ObjectException $exception) {
                echo $exception->getMessage();
            }
        } else {
            $value['VALUE'] = '';
        }

        return $value;
    }

    /**
     * Конвертируем данные при извлечении из БД
     * @param array $arProperty
     * @param array $value
     * @param string $format
     * @return array
     */
    public static function ConvertFromDB(array $arProperty, array $value, string $format = ''): array
    {
        if (!empty($value['VALUE'])) {
            try {
                $decoded = base64_decode($value['VALUE'], true);
                if ($decoded !== false) {
                    $unSerialized = unserialize($decoded, ['allowed_classes' => false]);
                    if ($unSerialized !== false) {
                        $value['VALUE'] = $unSerialized;
                    } else {
                        ShowError('Неправильная запись о расписании, обратитесь к админу портала!');
                        $value['VALUE'] = [];
                    }
                } else {
                    $value['VALUE'] = '';
                }
            } catch (ObjectException $exception) {
                echo $exception->getMessage();
            }
        }

        return $value;
    }

    /**
     * Представление формы редактирования значения
     * @param array $arProperty
     * @param array $value
     * @param array $arHtmlControl
     * @return string
     */
    public static function GetPropertyFieldHtml(array $arProperty, array $value, array $arHtmlControl): string
    {
        $weekDays = [
            'mon' => 'Понедельник',
            'tue' => 'Вторник',
            'wed' => 'Среда',
            'thu' => 'Четверг',
            'fri' => 'Пятница',
            'sat' => 'Суббота',
            'sun' => 'Воскресенье',
        ];

        $itemId = 'row_' . substr(md5($arHtmlControl['VALUE']), 0, 10); // ID для JS
        $fieldName = htmlspecialcharsbx($arHtmlControl['VALUE']);

        $arValue = $value['VALUE'];

        $select = '<select class="week_day" name="' . $fieldName . '[WEEK_DAY]">';
        foreach ($weekDays as $key => $day) {
            $selected = ($arValue['WEEK_DAY'] ?? '') === $key ? ' selected="selected"' : '';
            $select .= '<option value="' . $key . '"' . $selected . '>' . $day . '</option>';
        }
        $select .= '</select>';

        $html = '<div class="property_row" id="' . $itemId . '">';
        $html .= '<div class="reception_time">';
        $html .= $select;

        $timeFrom = $arValue['TIME_FROM'] ?? '';
        $timeTo = $arValue['TIME_TO'] ?? '';

        $html .= '&nbsp;время приёма: с&nbsp;<input type="time" name="' . $fieldName . '[TIME_FROM]" value="' . htmlspecialchars($timeFrom) . '">';
        $html .= '&nbsp;по&nbsp;<input type="time" name="' . $fieldName . '[TIME_TO]" value="' . htmlspecialchars($timeTo) . '">';

        if ($timeFrom !== '' && $timeTo !== '') {
            $html .= '&nbsp;&nbsp;<input type="button" style="height: auto;" value="x" title="Удалить" onclick="document.getElementById(\'' . $itemId . '\').parentNode.parentNode.remove()" />';
        }

        $html .= '</div>';
        $html .= '</div><br/>';

        return $html;
    }
}
