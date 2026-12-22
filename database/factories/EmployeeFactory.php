<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Dependent;
use App\Models\Document;
use App\Models\Employee;
use App\Support\NationalId;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * @extends Factory<Employee>
 */
class EmployeeFactory extends Factory
{
    protected $model = Employee::class;

    public function definition(): array
    {
        $nationalId = NationalId::withCheckDigit(fake()->unique()->numerify('1########'));

        return [
            'company_id' => Company::factory(),
            'employee_no' => fake()->unique()->bothify('EMP-####'),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'national_id_encrypted' => Crypt::encryptString($nationalId),
            'national_id_hash' => Employee::hashNationalId($nationalId),
            'national_id_last4' => substr($nationalId, -4),
            'insurance_number' => fake()->unique()->numerify('########'),
            'hire_date' => fake()->dateTimeBetween('-5 years', '-1 month'),
            'status' => 'active',
        ];
    }

    public function withBankDetails(): static
    {
        return $this->state(function (): array {
            $bankAccount = fake()->unique()->numerify('################');
            $sheba = $this->makeValidSheba(fake()->unique()->numerify('######################'));

            return [
                'bank_name' => fake()->company(),
                'bank_account_encrypted' => Crypt::encryptString($bankAccount),
                'bank_account_hash' => Employee::hashBankAccount($bankAccount),
                'bank_account_last4' => substr($bankAccount, -4),
                'sheba_encrypted' => Crypt::encryptString($sheba),
                'sheba_hash' => Employee::hashSheba($sheba),
                'sheba_last4' => substr($sheba, -4),
            ];
        });
    }

    public function withDependents(int $count = 1): static
    {
        return $this->afterCreating(function (Employee $employee) use ($count): void {
            for ($i = 0; $i < $count; $i++) {
                $nationalId = NationalId::withCheckDigit(fake()->unique()->numerify('2########'));

                $dependent = new Dependent([
                    'company_id' => $employee->company_id,
                    'employee_id' => $employee->id,
                    'name' => fake()->name(),
                    'relation' => 'child',
                    'birth_date' => fake()->dateTimeBetween('-15 years', '-1 year')->format('Y-m-d'),
                    'is_insured' => false,
                ]);
                $dependent->setNationalId($nationalId);
                $dependent->save();
            }
        });
    }

    public function withDocument(): static
    {
        return $this->afterCreating(function (Employee $employee): void {
            $content = "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF\n";
            $path = sprintf('employee-documents/%d/%s.pdf', $employee->company_id, Str::uuid()->toString());

            Storage::disk('local')->put($path, Crypt::encryptString($content));

            Document::create([
                'company_id' => $employee->company_id,
                'employee_id' => $employee->id,
                'uploaded_by' => null,
                'type' => 'id_card',
                'title' => 'مدرک نمونه',
                'original_name' => 'sample.pdf',
                'mime_type' => 'application/pdf',
                'size_bytes' => strlen($content),
                'path' => $path,
                'file_hash' => hash('sha256', $content),
            ]);
        });
    }

    public function terminated(): static
    {
        return $this->state(fn (): array => [
            'status' => 'terminated',
            'termination_date' => now()->toDateString(),
        ]);
    }

    private function makeValidSheba(string $bban): string
    {
        $numeric = $bban.'182700';
        $remainder = 0;

        foreach (str_split($numeric, 7) as $chunk) {
            $remainder = (int) ($remainder.$chunk) % 97;
        }

        $check = str_pad((string) (98 - $remainder), 2, '0', STR_PAD_LEFT);

        return 'IR'.$check.$bban;
    }
}
