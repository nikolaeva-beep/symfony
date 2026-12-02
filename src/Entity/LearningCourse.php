<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(
    name: 'learning_course',
    options: ['engine' => 'InnoDB', 'charset' => 'utf8mb4', 'collate' => 'utf8mb4_unicode_ci']
)]
#[ORM\UniqueConstraint(name: 'UNIQ_learning_course_slug', columns: ['slug'])]
class LearningCourse
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: LearningCourseCategory::class, inversedBy: 'courses')]
    #[ORM\JoinColumn(name: 'category_id', referencedColumnName: 'id', nullable: false)]
    private ?LearningCourseCategory $category = null;

    #[ORM\ManyToOne(targetEntity: LearningCourseLevel::class, inversedBy: 'courses')]
    #[ORM\JoinColumn(name: 'level_id', referencedColumnName: 'id', nullable: false)]
    private ?LearningCourseLevel $level = null;

    #[ORM\Column(length: 120)]
    private string $name = '';

    #[ORM\Column(name: 'small_description', type: 'text', nullable: true, columnDefinition: 'LONGTEXT')]
    private ?string $smallDescription = null;

    #[ORM\Column(name: 'full_description', type: 'text', nullable: true, columnDefinition: 'LONGTEXT')]
    private ?string $fullDescription = null;

    #[ORM\Column(length: 60, nullable: true)]
    private ?string $duration = null;

    #[ORM\Column(type: 'float', columnDefinition: 'DOUBLE')]
    private float $price = 0.0;

    #[ORM\Column(name: 'created_at', type: 'datetime')]
    private ?\DateTime $createdAt = null;

    #[ORM\Column(name: 'is_published', type: 'boolean')]
    private bool $isPublished = false;

    #[ORM\Column(length: 255, unique: true)]
    private string $slug = '';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $image = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $program = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $schedule = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCategory(): ?LearningCourseCategory
    {
        return $this->category;
    }

    public function setCategory(?LearningCourseCategory $category): static
    {
        if ($this->category === $category) {
            return $this;
        }

        $previousCategory = $this->category;
        $this->category = $category;
        $previousCategory?->removeCourse($this);
        $category?->addCourse($this);

        return $this;
    }

    public function getLevel(): ?LearningCourseLevel
    {
        return $this->level;
    }

    public function setLevel(?LearningCourseLevel $level): static
    {
        if ($this->level === $level) {
            return $this;
        }

        $previousLevel = $this->level;
        $this->level = $level;
        $previousLevel?->removeCourse($this);
        $level?->addCourse($this);

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getSmallDescription(): ?string
    {
        return $this->smallDescription;
    }

    public function setSmallDescription(?string $smallDescription): static
    {
        $this->smallDescription = $smallDescription;

        return $this;
    }

    public function getFullDescription(): ?string
    {
        return $this->fullDescription;
    }

    public function setFullDescription(?string $fullDescription): static
    {
        $this->fullDescription = $fullDescription;

        return $this;
    }

    public function getDuration(): ?string
    {
        return $this->duration;
    }

    public function setDuration(?string $duration): static
    {
        $this->duration = $duration;

        return $this;
    }

    public function getPrice(): float
    {
        return $this->price;
    }

    public function setPrice(float $price): static
    {
        $this->price = $price;

        return $this;
    }

    public function getCreatedAt(): ?\DateTime
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTime $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function isPublished(): bool
    {
        return $this->isPublished;
    }

    public function setIsPublished(bool $isPublished): static
    {
        $this->isPublished = $isPublished;

        return $this;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): static
    {
        $this->slug = $slug;

        return $this;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function setImage(?string $image): static
    {
        $this->image = $image;

        return $this;
    }

    public function getProgram(): ?string
    {
        return $this->program;
    }

    public function setProgram(?string $program): static
    {
        $this->program = $program;

        return $this;
    }

    public function getSchedule(): ?string
    {
        return $this->schedule;
    }

    public function setSchedule(?string $schedule): static
    {
        $this->schedule = $schedule;

        return $this;
    }
}
