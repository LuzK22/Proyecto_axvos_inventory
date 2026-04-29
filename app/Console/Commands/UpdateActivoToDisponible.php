<?php

namespace App\Console\Commands;

use App\Models\Asset;
use App\Models\Status;
use Illuminate\Console\Command;

class UpdateActivoToDisponible extends Command
{
    protected $signature = 'update:activo-to-disponible';
    protected $description = 'Actualizar activos con estado "Activo" a "Disponible"';

    public function handle()
    {
        $this->info('Buscando activos con estado "Activo"...');
        
        $disponibleStatus = Status::where('name', 'Disponible')->first();
        $activoStatus = Status::where('name', 'Activo')->first();

        if (!$activoStatus) {
            $this->error('No se encontró el estado "Activo"');
            return 1;
        }

        if (!$disponibleStatus) {
            $this->error('No se encontró el estado "Disponible"');
            return 1;
        }

        $count = Asset::where('status_id', $activoStatus->id)->count();
        
        if ($count === 0) {
            $this->info('No hay activos con estado "Activo" para actualizar');
            return 0;
        }

        $this->info("Encontrados {$count} activos con estado 'Activo'");
        
        if ($this->confirm('¿Desea actualizar estos activos a "Disponible"?')) {
            Asset::where('status_id', $activoStatus->id)
                ->update(['status_id' => $disponibleStatus->id]);
            
            $this->info("✅ {$count} activos actualizados de 'Activo' a 'Disponible'");
        } else {
            $this->info('Operación cancelada');
        }

        return 0;
    }
}
