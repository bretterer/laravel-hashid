<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table): void {
            $table->hashId()->primary();
            $table->foreignHashId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignHashId('editor_id', 20)->nullable()->references('id')->on('users')->nullOnDelete();
            $table->foreignHashId('member_id', prefix: 'mbr')->constrained('members')->cascadeOnDelete();
            $table->hashIdMorphs('commentable', prefix: 'cmt');
            $table->nullableHashIdMorphs('taggable', 'taggable_index', 12);
        });
    }
};
