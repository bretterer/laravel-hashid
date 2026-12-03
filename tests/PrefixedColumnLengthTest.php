<?php

use Bretterer\LaravelHashId\LaravelHashId;
use Bretterer\LaravelHashId\Traits\HasHashIds;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ColumnDefinition;
use Illuminate\Support\Facades\Schema;

class PrefixedLengthMember extends Model
{
    use HasHashIds;

    public $timestamps = false;

    protected $table = 'members';

    protected $guarded = [];

    public $incrementing = false;

    protected $keyType = 'string';

    public function idPrefix(): string
    {
        return 'mbr';
    }
}

class PrefixedLengthMembership extends Model
{
    use HasHashIds;

    public $timestamps = false;

    protected $table = 'memberships';

    protected $guarded = [];

    public $incrementing = false;

    protected $keyType = 'string';
}

function prefixedLengthColumn(Blueprint $table, string $name): ColumnDefinition
{
    return collect($table->getColumns())->firstWhere('name', $name);
}

describe('LaravelHashId::columnLength()', function () {
    it('is the hashId length without a prefix', function () {
        expect(LaravelHashId::columnLength())->toBe(LaravelHashId::DEFAULT_LENGTH)
            ->and(LaravelHashId::columnLength(null))->toBe(16)
            ->and(LaravelHashId::columnLength(''))->toBe(16)
            ->and(LaravelHashId::columnLength(null, 12))->toBe(12);
    });

    it('adds the prefix and separator lengths', function () {
        expect(LaravelHashId::columnLength('usr'))->toBe(20)
            ->and(LaravelHashId::columnLength('member'))->toBe(23)
            ->and(LaravelHashId::columnLength('mbr', 12))->toBe(16);
    });

    it('matches the length of ids generated for a prefixed model', function () {
        $model = new PrefixedLengthMember;

        expect(strlen($model->newUniqueId()))->toBe(LaravelHashId::columnLength($model->idPrefix()));
    });
});

describe('prefix-aware Blueprint macros', function () {
    beforeEach(function () {
        Schema::dropIfExists('memberships');
        Schema::dropIfExists('members');
        Schema::enableForeignKeyConstraints();
    });

    it('sizes hashId() for a prefix', function () {
        Schema::create('members', function (Blueprint $table) {
            expect($table->hashId(prefix: 'mbr')->length)->toBe(20)
                ->and($table->hashId('other_id')->length)->toBe(16)
                ->and($table->hashId('short_id', 12, 'mbr')->length)->toBe(16);
        });
    });

    it('sizes foreignHashId() for a prefix and still constrains it', function () {
        Schema::create('members', function (Blueprint $table) {
            $table->hashId(prefix: 'mbr')->primary();
        });

        Schema::create('memberships', function (Blueprint $table) {
            $table->hashId()->primary();
            $column = $table->foreignHashId('member_id', prefix: 'mbr');
            $column->constrained();

            expect($column->type)->toBe('char')
                ->and($column->length)->toBe(20);
        });

        $foreignKeys = Schema::getForeignKeys('memberships');

        expect($foreignKeys)->toHaveCount(1)
            ->and($foreignKeys[0]['columns'])->toBe(['member_id'])
            ->and($foreignKeys[0]['foreign_table'])->toBe('members');
    });

    it('stores prefixed ids through a prefixed foreign key', function () {
        Schema::create('members', function (Blueprint $table) {
            $table->hashId(prefix: 'mbr')->primary();
        });

        Schema::create('memberships', function (Blueprint $table) {
            $table->hashId()->primary();
            $table->foreignHashId('member_id', prefix: 'mbr')->constrained()->cascadeOnDelete();
        });

        $member = PrefixedLengthMember::create();
        $membership = PrefixedLengthMembership::create(['member_id' => $member->id]);

        expect($member->id)->toStartWith('mbr_')->toHaveLength(20)
            ->and($membership->fresh()->member_id)->toBe($member->id);

        $member->delete();

        expect(PrefixedLengthMembership::count())->toBe(0);
    });

    it('sizes hashIdMorphs() id column by length or prefix', function () {
        Schema::create('members', function (Blueprint $table) {
            $table->hashIdMorphs('default');
            $table->hashIdMorphs('sized', length: 12);
            $table->hashIdMorphs('prefixed', 'prefixed_index', prefix: 'mbr');

            expect(prefixedLengthColumn($table, 'default_id')->length)->toBe(16)
                ->and(prefixedLengthColumn($table, 'sized_id')->length)->toBe(12)
                ->and(prefixedLengthColumn($table, 'prefixed_id')->length)->toBe(20);
        });

        expect(collect(Schema::getIndexes('members'))->pluck('name'))->toContain('prefixed_index');
    });

    it('sizes nullableHashIdMorphs() id column by length or prefix', function () {
        Schema::create('members', function (Blueprint $table) {
            $table->nullableHashIdMorphs('default');
            $table->nullableHashIdMorphs('prefixed', prefix: 'mbr');

            expect(prefixedLengthColumn($table, 'default_id')->length)->toBe(16)
                ->and(prefixedLengthColumn($table, 'prefixed_id')->length)->toBe(20)
                ->and(prefixedLengthColumn($table, 'prefixed_id')->nullable)->toBeTrue();
        });
    });
});
