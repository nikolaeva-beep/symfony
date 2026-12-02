<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(
    name: 'learning_course_level',
    options: ['engine' => 'InnoDB', 'charset' => 'utf8mb4', 'collate' => 'utf8mb4_unicode_ci']
)]
class LearningCourseLevel
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(length: 30)]
    private string $name = '';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $prerequisite = null;

    /** @var Collection<int, LearningCourse> */
    #[ORM\OneToMany(targetEntity: LearningCourse::class, mappedBy: 'level')]
    private Collection $courses;

    public function __construct()
    {
        $this->courses = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getPrerequisite(): ?string
    {
        return $this->prerequisite;
    }

    public function setPrerequisite(?string $prerequisite): static
    {
        $this->prerequisite = $prerequisite;

        return $this;
    }

    /**
     * @return Collection<int, LearningCourse>
     */
    public function getCourses(): Collection
    {
        return $this->courses;
    }

    public function addCourse(LearningCourse $course): static
    {
        if (!$this->courses->contains($course)) {
            $this->courses->add($course);
        }

        if ($course->getLevel() !== $this) {
            $course->setLevel($this);
        }

        return $this;
    }

    public function removeCourse(LearningCourse $course): static
    {
        if ($this->courses->removeElement($course) && $course->getLevel() === $this) {
            $course->setLevel(null);
        }

        return $this;
    }
}
