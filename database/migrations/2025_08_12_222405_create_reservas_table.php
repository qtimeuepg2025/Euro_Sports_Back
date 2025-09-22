<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('reservas', function (Blueprint $table) {
            $table->id(); // Chave primária
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('cascade');
            $table->foreignId('quadra_id')->constrained('quadras')->onDelete('cascade');
            $table->enum('tipo_reserva', ['unica', 'mensal']);

            $table->foreignId('mensalidade_id')->nullable()->constrained('mensalidades')->onDelete('set null');
            $table->foreignId('pagamento_id')->nullable()->constrained('pagamentos')->onDelete('set null');

            $table->decimal('pagamento_faltante', 8, 2)->nullable();
            $table->date('data');
            $table->string('slot');
            $table->enum('status', ['pendente', 'confirmada', 'cancelada', 'finalizada']);
            $table->string('cliente_nome')->nullable();

            $table->timestamp('expires_at')->nullable(); // <--- campo adicionado para expiração da reserva

            $table->timestamps(); // created_at e updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reservas');
    }
};

