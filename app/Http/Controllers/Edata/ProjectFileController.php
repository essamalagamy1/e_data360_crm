<?php

namespace App\Http\Controllers\Edata;

use App\Models\EdataProjectFile;
use App\Models\User;
use App\Support\Edata\Access;
use App\Support\Edata\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Files attached to a project: Power BI, Excel, documents, images, archives.
 * Whoever can open the project can see, download and add files. A file is
 * removed by whoever added it, the account owner, or whoever may edit projects.
 * Files are stored outside the public folder and served only through here.
 */
class ProjectFileController extends BaseController
{
    /** Allowed types, by extension. A .pbix is a zip inside, so the extension is what counts. */
    public const TYPES = [
        'pbix', 'pbit', 'pbip', 'pbids',
        'xlsx', 'xlsm', 'xlsb', 'xls', 'csv',
        'docx', 'doc', 'pptx', 'ppt', 'pdf', 'txt', 'json', 'xml', 'sql',
        'png', 'jpg', 'jpeg', 'webp', 'gif', 'svg',
        'zip', 'rar', '7z',
        'twbx', 'twb', 'mp4', 'mov',
    ];

    /** Largest file, in kilobytes (100 MB, the server's upload limit). */
    public const MAX_KB = 102400;

    public const DISK = 'local';

    public function store(Request $request, int $project)
    {
        $me = $this->me();
        $record = Access::projects($me)->findOrFail($project);

        $request->validate([
            'files' => 'required|array|max:10',
            'files.*' => 'required|file|max:' . self::MAX_KB,
        ], [
            'files.required' => __('اختر ملفاً واحداً على الأقل.'),
            'files.max' => __('يمكن رفع 10 ملفات بحد أقصى في المرة الواحدة.'),
            'files.*.max' => __('حجم الملف أكبر من 100 ميجا.'),
            'files.*.uploaded' => __('تعذر رفع الملف، قد يكون أكبر من 100 ميجا.'),
        ], ['files' => __('الملفات'), 'files.*' => __('الملف')]);

        foreach ($request->file('files') as $file) {
            $extension = strtolower($file->getClientOriginalExtension());
            if (!in_array($extension, self::TYPES, true)) {
                return $this->failed(__('نوع الملف غير مسموح') . ': ' . $file->getClientOriginalName());
            }
        }

        $names = [];
        foreach ($request->file('files') as $file) {
            $extension = strtolower($file->getClientOriginalExtension());
            $name = Str::limit(trim(preg_replace('/[\x00-\x1F\x7F\/\\\\]+/u', ' ', $file->getClientOriginalName())), 240, '');
            $stored = $file->storeAs('edata/projects/' . $record->id, Str::random(32) . '.' . $extension, self::DISK);

            EdataProjectFile::create([
                'company_id' => $this->companyId(),
                'project_id' => $record->id,
                'user_id' => $me->id,
                'name' => $name !== '' ? $name : ('file.' . $extension),
                'extension' => $extension,
                'path' => $stored,
                'size' => (int) $file->getSize(),
            ]);
            $names[] = $name;
        }

        Audit::record('updated', 'project', $record->id, $record->project_name, null, ['الملفات' => 'إرفاق ' . implode('، ', $names)]);

        $message = count($names) === 1 ? __('تم إرفاق الملف.') : __('تم إرفاق الملفات') . ' (' . count($names) . ').';

        return $this->done($message, route('projects.show', [$record->id, 'tab' => 'files']));
    }

    public function download(int $project, int $file)
    {
        $record = Access::projects($this->me())->findOrFail($project);
        $item = $this->find($record->id, $file);

        if (!Storage::disk(self::DISK)->exists($item->path)) {
            abort(404);
        }

        return Storage::disk(self::DISK)->download($item->path, $item->name);
    }

    public function destroy(int $project, int $file)
    {
        $me = $this->me();
        $record = Access::projects($me)->findOrFail($project);
        $item = $this->find($record->id, $file);

        if (!self::canRemove($me, $item)) {
            abort(403);
        }

        Storage::disk(self::DISK)->delete($item->path);
        $item->delete();
        Audit::record('updated', 'project', $record->id, $record->project_name, ['الملفات' => 'حذف ' . $item->name], null);

        return $this->done(__('تم حذف الملف.'), route('projects.show', [$record->id, 'tab' => 'files']));
    }

    public static function canRemove(User $me, EdataProjectFile $item): bool
    {
        return (int) $item->user_id === (int) $me->id || Access::isOwner($me) || $me->can('edit project');
    }

    private function find(int $projectId, int $file): EdataProjectFile
    {
        return EdataProjectFile::where('company_id', $this->companyId())
            ->where('project_id', $projectId)
            ->findOrFail($file);
    }
}
