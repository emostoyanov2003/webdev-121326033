<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up():void
    {
        Schema::table('english_users',fn(Blueprint $table)=>$table->string('google_subject')->nullable()->unique());
        Schema::create('english_api_sessions',function(Blueprint $table){
            $table->id();
            $table->foreignId('user_id')->constrained('english_users')->cascadeOnDelete();
            $table->string('token_hash',64)->unique();
            $table->string('browser_session',128)->index();
            $table->timestamp('expires_at')->index();
            $table->timestamps();
        });
    }
    public function down():void
    {
        Schema::dropIfExists('english_api_sessions');
        Schema::table('english_users',function(Blueprint $table){$table->dropUnique(['google_subject']);$table->dropColumn('google_subject');});
    }
};
