<div>
    <table class="td-left" style="border-collapse:collapse;">
        <tbody>
        <tr>
            <td><strong>CLASS TEACHER'S COMMENT:</strong></td>
            <td>  {{ $exr->t_comment ?: str_repeat('__', 40) }}</td>
        </tr>
        <tr>
            <td><strong>PRINCIPAL'S COMMENT:</strong></td>
            <td>  {{ $exr->p_comment ?: str_repeat('__', 40) }}</td>
        </tr>
        <tr>
            <td><strong>NEXT TERM BEGINS:</strong></td>
            <td>{{ !empty($s['term_begins']) ? date('l\, jS F\, Y', strtotime($s['term_begins'])) : '-' }}</td>
        </tr>
        <tr>
            <td><strong>NEXT TERM FEES:</strong></td>
            <td>{{ \App\Helpers\NepaliHelper::formatNpr($s['next_term_fees_'.strtolower($ct)] ?? 0) }}</td>
        </tr>
        </tbody>
    </table>
</div>
