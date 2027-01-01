<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class DemoCatalogSeeder extends Seeder
{
    public function run()
    {
        // Never modify an existing catalogue. This is original fictional demo
        // metadata and short original demo prose, not scraped protected books.
        if (DB::table('books')->exists()) {
            return;
        }
        DB::transaction(function () {
            $genres = [];
            foreach (['fiction' => 'Проза', 'adventure' => 'Приключения', 'science' => 'Наука', 'poetry' => 'Поэзия', 'fantasy' => 'Фантастика'] as $slug => $name) {
                DB::table('genres')->updateOrInsert(['genre' => $slug], ['genrename' => $name]);
                $genres[$slug] = DB::table('genres')->where('genre', $slug)->value('id');
            }
            DB::table('book_status')->updateOrInsert(['status' => 'Доступна'], []);
            $status = DB::table('book_status')->where('status', 'Доступна')->value('id');
            $rows = [
                ['Тихий берег', 'Анна Северова', 'fiction', 'История возвращения в маленький город у моря.', 4.8],
                ['Карта исчезнувших рек', 'Марк Ветров', 'adventure', 'Путешествие вдоль забытых троп и старых карт.', 4.9],
                ['Свет далёких миров', 'Елена Орлова', 'science', 'Доступное введение в мир звёзд и планет.', 4.7],
                ['Письма в дождь', 'Анна Северова', 'poetry', 'Небольшой цикл стихотворений о памяти и надежде.', 4.5],
                ['Город под куполом', 'Илья Соколов', 'fantasy', 'Далёкий город ищет свой путь за пределами привычного мира.', 4.9],
                ['Тропа к маяку', 'Марк Ветров', 'adventure', 'Друзья решают загадку оставленного маяка.', 4.6],
                ['Геометрия повседневности', 'Елена Орлова', 'science', 'Как математические идеи проявляются вокруг нас.', 4.4],
                ['Время одуванчиков', 'Нина Лескова', 'fiction', 'Четыре истории о переменах в обычной жизни.', 4.6],
                ['Сны над облаками', 'Илья Соколов', 'fantasy', 'Пилот обнаруживает необычную станцию в небе.', 4.8],
                ['Окна зимы', 'Нина Лескова', 'poetry', 'Тёплые зарисовки о зимних вечерах.', 4.3],
            ];
            Storage::makeDirectory('public/demo');
            $ids = [];
            foreach ($rows as $i => $row) {
                [$title, $author, $genre, $description, $rating] = $row;
                $path = 'public/demo/book-'.($i + 1).'.zip';
                $zip = new ZipArchive();
                if ($zip->open(Storage::path($path), ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                    throw new \RuntimeException('Cannot write demo book');
                }
                $zip->addFromString('demo.txt', $title."\n\nЭто оригинальный демонстрационный текст для проверки электронной библиотеки.\n\n".$description."\nУтром всё вокруг изменилось: на горизонте появилось солнце.\n");
                $zip->close();
                $ids[] = DB::table('books')->insertGetId([
                    'title' => $title, 'author' => $author,
                    'description' => $description.' Художественный пример каталога.',
                    'genre_book_id' => $genres[$genre], 'book_status_id' => $status,
                    'bookurl' => $path, 'reting' => $rating,
                    'release' => '2022', 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            DB::table('actions')->insert(['title_action' => 'Откройте новую книгу', 'description_action' => 'Демонстрационная подборка жанров и историй.', 'img_action' => '', 'books_action' => json_encode(array_slice($ids, 0, 5)), 'created_at' => now(), 'updated_at' => now()]);
        });
    }
}
