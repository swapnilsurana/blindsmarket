<?php 
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Imports\PriceTableImport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Storage;
use App\Models\Category;
use Filament\Notifications\Notification;

class PriceTableUploadController extends Controller
{
    // Keep your web route method here
    public function upload(Request $request)
    {
        $request->validate([
            'category_id' => 'required|exists:categories,id',
            'price_group' => 'required|string',
            'system_type' => 'nullable|string',
            'file' => 'required|string',
        ]);

        self::processUpload($request->category_id, $request->price_group, $request->file,$request->system_type);

        return response()->json(['success' => true, 'message' => 'Price Table Uploaded Successfully']);
    }

    // ✅ New static method for programmatic usage
    public static function processUpload($categoryId, $priceGroup, $file, $systemType)
    {
        $path = storage_path('app/public/' . $file);

        if (!file_exists($path)) {
            Notification::make()
                ->title('File not found')
                ->danger()
                ->send();
            return;
        }

        Excel::import(new PriceTableImport($categoryId, $priceGroup ,$systemType), $path);

        Notification::make()
            ->title('Price Table Imported Successfully')
            ->success()
            ->send();
    }
}
