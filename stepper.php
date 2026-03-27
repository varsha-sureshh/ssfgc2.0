<?php
// stepper.php
// Expected variables: $currentStep = (1, 2, 3, or 4)

$steps = [
    1 => ["label" => "Personal info", "icon" => "fa-user"],
    2 => ["label" => "Educational", "icon" => "fa-graduation-cap"],
    3 => ["label" => "Other Details", "icon" => "fa-file-alt"],
    4 => ["label" => "Uploads", "icon" => "fa-upload"]
];
?>

<div class="w-full max-w-3xl mx-auto mb-10 px-4">
    <div class="flex items-center justify-between relative">
        <!-- Connecting Line -->
        <div class="absolute left-0 top-1/2 -translate-y-1/2 w-full h-[3px] step-line-bg -z-10 rounded-full transition-colors"></div>
        <div class="absolute left-0 top-1/2 -translate-y-1/2 h-[3px] step-line-active z-0 rounded-full transition-all duration-500" 
             style="width: <?= (($currentStep - 1) / (count($steps) - 1)) * 100 ?>%;"></div>

        <?php foreach ($steps as $stepNum => $stepInfo): ?>
            <?php 
                $isCompleted = $stepNum < $currentStep;
                $isActive = $stepNum == $currentStep;
                
                $circleClass = "step-circle";
                if ($isActive) $circleClass .= " active";
                if ($isCompleted) $circleClass .= " completed";
            ?>
            
            <div class="flex flex-col items-center relative z-10 group">
                <div class="<?= $circleClass ?> shadow-lg text-lg flex items-center justify-center relative">
                    <?php if($isCompleted): ?>
                        <i class="fas fa-check"></i>
                    <?php else: ?>
                        <i class="fas <?= $stepInfo['icon'] ?> text-sm"></i>
                    <?php endif; ?>
                </div>
                <!-- Tooltip Label -->
                <span class="absolute -bottom-8 whitespace-nowrap text-xs font-semibold text-white bg-black/60 px-3 py-1 rounded-full opacity-0 group-hover:opacity-100 transition-opacity backdrop-blur-md hidden sm:block">
                    <?= $stepInfo['label'] ?>
                </span>
            </div>
        <?php endforeach; ?>
    </div>
</div>
